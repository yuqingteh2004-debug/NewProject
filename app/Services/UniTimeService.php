<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class UniTimeService
{
    protected $baseUrl;
    protected $username;
    protected $password;

    public function __construct()
    {
        $this->baseUrl = config('services.unitime.base_url', 'http://localhost:8080/UniTime');
        $this->username = env('UNITIME_USERNAME', 'admin');
        $this->password = env('UNITIME_PASSWORD', 'admin');
    }

    /**
     * Test connection to UniTime
     */
    public function testConnection()
    {
        try {
            $response = Http::timeout(10)->get("{$this->baseUrl}/login.action");
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Upload XML data to UniTime via Data Exchange API
     */
    public function uploadXmlToUniTime(string $xmlContent, string $type): bool
    {
        try {
            $response = Http::timeout(30)
                ->withBasicAuth($this->username, $this->password)
                ->attach('file', $xmlContent, $type . '.xml')
                ->post("{$this->baseUrl}/dataExchange", [
                    'type' => $type,  // e.g. 'staff', 'offerings', 'rooms', 'classes'
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            \Log::error('UniTime XML Upload Error: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Get all academic sessions
     */
    public function getAcademicSessions()
    {
        try {
            $response = Http::get("{$this->baseUrl}/rest/academicinit.action");
            return $response->json();
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get instructors (teachers)
     */
    public function getInstructors()
    {
        try {
            $response = Http::get("{$this->baseUrl}/rest/instructors.action");
            return $response->json();
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get classes
     */
    public function getClasses()
    {
        try {
            $response = Http::get("{$this->baseUrl}/rest/classes.action");
            return $response->json();
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get rooms
     */
    public function getRooms()
    {
        try {
            $response = Http::get("{$this->baseUrl}/rest/rooms.action");
            return $response->json();
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Get timetable/schedule
     */
    public function getTimetable($classId = null)
    {
        try {
            $url = "{$this->baseUrl}/rest/classes.action";
            if ($classId) {
                $url .= "?id={$classId}";
            }
            $response = Http::get($url);
            return $response->json();
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }
}

