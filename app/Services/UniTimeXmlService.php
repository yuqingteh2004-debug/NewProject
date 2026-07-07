<?php

namespace App\Services;

class UniTimeXmlService
{
    /**
     * Build Teachers/Staff XML for UniTime
     */
    public function buildTeachersXml(array $teachers, string $term = '2024-Spring', string $year = '2024', string $campus = 'RivervalePS'): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<staff created="' . now()->toDateTimeString() . '" term="' . htmlspecialchars($term) . '" year="' . htmlspecialchars($year) . '" campus="' . htmlspecialchars($campus) . '">' . "\n";
        
        foreach ($teachers as $teacher) {
            $xml .= '  <staffMember externalId="' . htmlspecialchars($teacher['id'] ?? $teacher['staff_id']) . '" id="' . strtoupper(str_replace(' ', '', $teacher['name'])) . '">' . "\n";
            $xml .= '    <name>' . htmlspecialchars($teacher['name']) . '</name>' . "\n";
            $xml .= '    <title>Teacher</title>' . "\n";
            $xml .= '    <dept>' . htmlspecialchars($teacher['subject']) . '</dept>' . "\n";
            $xml .= '    <email>' . strtolower(str_replace(' ', '.', $teacher['name'])) . '@rivervale.edu.my</email>' . "\n";
            $xml .= '  </staffMember>' . "\n";
        }
        
        $xml .= '</staff>';
        return $xml;
    }

    /**
     * Build Rooms XML for UniTime
     */
    public function buildRoomsXml(array $rooms, string $term = '2024-Spring', string $year = '2024', string $campus = 'RivervalePS'): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<buildings term="' . htmlspecialchars($term) . '" year="' . htmlspecialchars($year) . '" campus="' . htmlspecialchars($campus) . '">' . "\n";
        
        foreach ($rooms as $room) {
            $building = substr($room['room_number'] ?? $room['name'], 0, 1); // Extract building number
            if (!is_numeric($building)) {
                $building = 'A'; // fallback
            }
            $xml .= '  <building id="' . $building . '" abbreviation="BL' . $building . '" name="Building ' . $building . '">' . "\n";
            $xml .= '    <room id="' . htmlspecialchars($room['room_number'] ?? $room['name']) . '" name="' . htmlspecialchars($room['room_number'] ?? $room['name']) . '" capacity="' . ($room['capacity'] ?? 35) . '" type="classroom"/>' . "\n";
            $xml .= '  </building>' . "\n";
        }
        
        $xml .= '</buildings>';
        return $xml;
    }

    /**
     * Build Classes/Courses XML for UniTime
     */
    public function buildClassesXml(array $classes, string $term = '2024-Spring', string $year = '2024', string $campus = 'RivervalePS'): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<offerings term="' . htmlspecialchars($term) . '" year="' . htmlspecialchars($year) . '" campus="' . htmlspecialchars($campus) . '">' . "\n";

        foreach ($classes as $class) {
            $subjectName = $class['subject'] ?? $class['subject_name'] ?? 'Class';
            $courseId = strtoupper(str_replace([' ', '-'], '', $subjectName));
            $classId = strtoupper(str_replace([' ', '-'], '', $class['class_code'] ?? $class['name'] ?? 'CLASS'));
            
            $teacherName = $class['teacher']['name'] ?? $class['instructor'] ?? 'Teacher';
            $instructorId = strtoupper(str_replace(' ', '', $teacherName));
            
            $roomName = $class['room']['room_number'] ?? $class['room'] ?? 'Room';
            
            $xml .= '  <offering id="' . $classId . '">' . "\n";
            $xml .= '    <course id="' . $courseId . '" subject="' . substr($subjectName, 0, 3) . '" courseNbr="' . $classId . '" title="' . htmlspecialchars($subjectName) . '"/>' . "\n";
            $xml .= '    <class id="' . $classId . '" suffix="' . htmlspecialchars($class['class_name'] ?? $class['name'] ?? 'Class') . '">' . "\n";
            $xml .= '      <instructor id="' . $instructorId . '"/>' . "\n";
            $xml .= '      <room id="' . htmlspecialchars($roomName) . '"/>' . "\n";
            $xml .= '    </class>' . "\n";
            $xml .= '  </offering>' . "\n";
        }

        $xml .= '</offerings>';
        return $xml;
    }

    /**
     * Build Timetable XML for UniTime (Mocking tool)
     */
    public function buildTimetableXml(array $classes, string $term = '2024-Spring', string $year = '2024', string $campus = 'RivervalePS'): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<classes term="' . htmlspecialchars($term) . '" year="' . htmlspecialchars($year) . '" campus="' . htmlspecialchars($campus) . '">' . "\n";

        foreach ($classes as $class) {
            $classId = strtoupper(str_replace([' ', '-'], '', $class['class_code'] ?? $class['name'] ?? 'CLASS'));
            
            $xml .= '  <class id="' . $classId . '">' . "\n";
            
            // Monday to Friday
            $days = ['MON', 'TUE', 'WED', 'THU', 'FRI'];
            $times = ['07:30', '08:10', '08:50', '09:30', '10:30', '11:10', '11:50', '12:30'];
            
            // Assign random periods for mock data
            foreach ($days as $dayIdx => $day) {
                $period = rand(0, count($times) - 1);
                $xml .= '    <class-meeting day="' . $dayIdx . '" startTime="' . str_replace(':', '', $times[$period]) . '" endTime="' . str_replace(':', '', $times[$period + 1] ?? '13:00') . '"/>' . "\n";
            }
            
            $xml .= '  </class>' . "\n";
        }

        $xml .= '</classes>';
        return $xml;
    }
}
