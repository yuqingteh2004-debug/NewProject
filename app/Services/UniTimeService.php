<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class UniTimeService
{
    public $baseUrl;
    public $username;
    public $password;
    public $term;
    public $year;
    public $campus;
    public $autoSync;
    public $syncFrequency;

    public function __construct()
    {
        $settings = [];
        try {
            if (Schema::hasTable('unitime_settings')) {
                $settings = DB::table('unitime_settings')->pluck('value', 'key')->toArray();
            }
        } catch (\Exception $e) {
            // Ignore if DB is unmigrated or connection is not established
        }

        $this->baseUrl = $settings['unitime_url'] ?? config('services.unitime.base_url', env('UNITIME_BASE_URL', 'http://localhost:8080/UniTime'));
        $this->username = $settings['unitime_username'] ?? env('UNITIME_USERNAME', 'admin');
        $this->password = $settings['unitime_password'] ?? env('UNITIME_PASSWORD', 'admin');
        $this->term = $settings['unitime_term'] ?? env('UNITIME_TERM', '2024-Spring');
        $this->year = $settings['unitime_year'] ?? env('UNITIME_YEAR', '2024');
        $this->campus = $settings['unitime_campus'] ?? env('UNITIME_CAMPUS', 'RivervalePS');
        $this->autoSync = isset($settings['unitime_auto_sync']) ? (bool)$settings['unitime_auto_sync'] : false;
        $this->syncFrequency = $settings['unitime_sync_frequency'] ?? 'daily';
    }

    /**
     * Test connection to UniTime and verify authentication
     */
    public function testConnection(): array
    {
        try {
            // Test reachability first
            $response = Http::timeout(5)->get("{$this->baseUrl}/login.action");
            if (!$response->successful() && $response->status() !== 404) {
                return [
                    'success' => false,
                    'message' => 'UniTime server reached but returned HTTP status ' . $response->status()
                ];
            }

            // Test credentials and term API exchange
            $apiResponse = Http::timeout(5)
                ->withBasicAuth($this->username, $this->password)
                ->get("{$this->baseUrl}/api/exchange", [
                    'term' => $this->term,
                    'type' => 'classes'
                ]);

            if ($apiResponse->status() === 401) {
                return [
                    'success' => false,
                    'message' => 'Authentication failed: Invalid username or password.'
                ];
            }

            return [
                'success' => true,
                'message' => 'Connection successful! Authenticated with UniTime.'
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Connection failed: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Upload XML data to UniTime via programmatic Data Exchange API
     */
    public function uploadXmlToUniTime(string $xmlContent, string $type): bool
    {
        return $this->exportXmlToUniTime($xmlContent, $type);
    }

    /**
     * Programmatically export XML to UniTime (POST /api/exchange)
     */
    public function exportXmlToUniTime(string $xmlContent, string $type): bool
    {
        try {
            $response = Http::timeout(30)
                ->withBasicAuth($this->username, $this->password)
                ->withHeaders(['Content-Type' => 'application/xml'])
                ->withBody($xmlContent, 'application/xml')
                ->post("{$this->baseUrl}/api/exchange?type={$type}");

            if ($response->successful()) {
                return true;
            }

            Log::error("UniTime API XML Export failed for {$type}. Status: " . $response->status() . " Response: " . $response->body());
            return false;
        } catch (\Exception $e) {
            Log::error("UniTime API XML Export Error ({$type}): " . $e->getMessage());
            return false;
        }
    }

    /**
     * Programmatically import classes/timetable XML from UniTime (GET /api/exchange)
     */
    public function importClassesXmlFromUniTime(): ?string
    {
        try {
            $response = Http::timeout(30)
                ->withBasicAuth($this->username, $this->password)
                ->get("{$this->baseUrl}/api/exchange", [
                    'term' => $this->term,
                    'type' => 'classes'
                ]);

            if ($response->successful()) {
                return $response->body();
            }

            Log::error("UniTime API XML Import failed. Status: " . $response->status() . " Response: " . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error("UniTime API XML Import Exception: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get all academic sessions
     */
    public function getAcademicSessions()
    {
        try {
            $response = Http::withBasicAuth($this->username, $this->password)
                ->get("{$this->baseUrl}/rest/academicinit.action");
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
            $response = Http::withBasicAuth($this->username, $this->password)
                ->get("{$this->baseUrl}/rest/instructors.action");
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
            $response = Http::withBasicAuth($this->username, $this->password)
                ->get("{$this->baseUrl}/rest/classes.action");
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
            $response = Http::withBasicAuth($this->username, $this->password)
                ->get("{$this->baseUrl}/rest/rooms.action");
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
            $response = Http::withBasicAuth($this->username, $this->password)->get($url);
            return $response->json();
        } catch (\Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Fetch generated timetable XML from UniTime (for import)
     */
    public function fetchTimetableFromUniTime(string $term): ?string
    {
        try {
            $response = Http::timeout(30)
                ->withBasicAuth($this->username, $this->password)
                ->get("{$this->baseUrl}/api/exchange", [
                    'term' => $term,
                    'type' => 'classes'
                ]);

            if ($response->successful()) {
                return $response->body();
            }

            Log::error("Failed to fetch timetable from UniTime. Status: " . $response->status());
            return null;
        } catch (\Exception $e) {
            Log::error("Error fetching timetable from UniTime: " . $e->getMessage());
            return null;
        }
    }
}
