<?php

namespace App\Services;

class UniTimeXmlService
{
    /**
     * Build Teachers/Staff XML for UniTime
     */
    public function buildTeachersXml(array $teachers): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<staff created="' . now()->toDateTimeString() . '" term="2024-Spring" year="2024" campus="RivervalePS">' . "\n";
        
        foreach ($teachers as $teacher) {
            $xml .= '  <staffMember externalId="' . $teacher['id'] . '" id="' . strtoupper(str_replace(' ', '', $teacher['name'])) . '">' . "\n";
            $xml .= '    <name>' . $teacher['name'] . '</name>' . "\n";
            $xml .= '    <title>Teacher</title>' . "\n";
            $xml .= '    <dept>' . $teacher['subject'] . '</dept>' . "\n";
            $xml .= '    <email>' . strtolower(str_replace(' ', '.', $teacher['name'])) . '@rivervale.edu.my</email>' . "\n";
            $xml .= '  </staffMember>' . "\n";
        }
        
        $xml .= '</staff>';
        return $xml;
    }

    /**
     * Build Rooms XML for UniTime
     */
    public function buildRoomsXml(array $rooms): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<buildings term="2024-Spring" year="2024" campus="RivervalePS">' . "\n";
        
        foreach ($rooms as $room) {
            $building = substr($room['name'], 0, 1); // Extract building number
            $xml .= '  <building id="' . $building . '" abbreviation="BL' . $building . '" name="Building ' . $building . '">' . "\n";
            $xml .= '    <room id="' . $room['name'] . '" name="' . $room['name'] . '" capacity="' . ($room['capacity'] ?? 35) . '" type="classroom"/>' . "\n";
            $xml .= '  </building>' . "\n";
        }
        
        $xml .= '</buildings>';
        return $xml;
    }

    /**
     * Build Classes/Courses XML for UniTime
     */
    public function buildClassesXml(array $classes): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<offerings term="2024-Spring" year="2024" campus="RivervalePS">' . "\n";

        foreach ($classes as $class) {
            $courseId = strtoupper(str_replace([' ', '-'], '', $class['course']));
            $classId = strtoupper(str_replace([' ', '-'], '', $class['name']));
            $instructorId = strtoupper(str_replace(' ', '', $class['instructor']));
            
            $xml .= '  <offering id="' . $classId . '">' . "\n";
            $xml .= '    <course id="' . $courseId . '" subject="' . substr($class['course'], 0, 3) . '" courseNbr="' . $class['name'] . '" title="' . $class['course'] . '"/>' . "\n";
            $xml .= '    <class id="' . $classId . '" suffix="' . $class['name'] . '">' . "\n";
            $xml .= '      <instructor id="' . $instructorId . '"/>' . "\n";
            $xml .= '      <room id="' . $class['room'] . '"/>' . "\n";
            $xml .= '    </class>' . "\n";
            $xml .= '  </offering>' . "\n";
        }

        $xml .= '</offerings>';
        return $xml;
    }

    /**
     * Build Timetable XML for UniTime
     */
    public function buildTimetableXml(array $classes): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
        $xml .= '<classes term="2024-Spring" year="2024" campus="RivervalePS">' . "\n";

        foreach ($classes as $class) {
            $classId = strtoupper(str_replace([' ', '-'], '', $class['name']));
            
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
