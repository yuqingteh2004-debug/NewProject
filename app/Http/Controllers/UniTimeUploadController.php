<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Http;
use App\Services\UniTimeService;
use App\Services\UniTimeXmlService;

class UniTimeUploadController extends Controller
{
    protected $unitimeService;
    protected $xmlService;

    public function __construct(UniTimeService $unitimeService, UniTimeXmlService $xmlService)
    {
        $this->unitimeService = $unitimeService;
        $this->xmlService = $xmlService;
    }

    /**
     * Upload Rivervale PS data to UniTime programmatically using Data Exchange API
     */
    public function uploadData()
    {
        // 1. Your Mock Data
        $teachers = [
            ['id' => 1, 'name' => 'Pn. Siti Rahimah', 'subject' => 'Mathematics'],
            ['id' => 2, 'name' => 'Mr. David Lim', 'subject' => 'English'],
            ['id' => 3, 'name' => 'En. Rajan', 'subject' => 'Science'],
        ];

        $rooms = [
            ['name' => '4-01', 'capacity' => 35],
            ['name' => '4-02', 'capacity' => 35],
        ];

        $classes = [
            ['id' => 1, 'name' => '4A', 'course' => 'Mathematics', 'instructor' => 'Pn. Siti Rahimah', 'room' => '4-01'],
            ['id' => 2, 'name' => '4B', 'course' => 'English', 'instructor' => 'Mr. David Lim', 'room' => '4-02'],
        ];

        // 2. Generate the XML structures using your services
        $teachersXml = $this->xmlService->buildTeachersXml($teachers);
        $roomsXml    = $this->xmlService->buildRoomsXml($rooms);
        $classesXml  = $this->xmlService->buildClassesXml($classes);

        // 3. Post directly to UniTime's programmatic Data Exchange API endpoint
        // (Uses Basic Auth credentials defined in your configuration)
        $username = config('services.unitime.username', 'admin');
        $password = config('services.unitime.password', 'admin');
        $baseUrl  = 'http://localhost:8080/UniTime/api/exchange'; 

        $results = [
            'teachers' => $this->sendToDataExchange($baseUrl, $teachersXml, 'staff', $username, $password),
            'rooms'    => $this->sendToDataExchange($baseUrl, $roomsXml, 'buildings', $username, $password),
            'classes'  => $this->sendToDataExchange($baseUrl, $classesXml, 'offerings', $username, $password),
        ];

        // 4. Returns your custom status view layout dashboard seamlessly
        return view('unitime.upload-status', ['results' => $results]);
    }

    /**
     * Helper to send programmatic XML request to UniTime Data Exchange
     */
    private function sendToDataExchange($url, $xmlContent, $type, $username, $password)
    {
        try {
            $response = Http::withBasicAuth($username, $password)
                ->withHeaders(['Content-Type' => 'application/xml'])
                ->withBody($xmlContent, 'application/xml')
                ->post("{$url}?type={$type}");

            // If UniTime accepts the XML file into its exchange queue, return true
            return $response->successful();
        } catch (\Exception $e) {
            return false;
        }
    }
}
