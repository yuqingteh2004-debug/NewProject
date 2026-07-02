@extends('layouts.app')
@section('title', 'UniTime Upload Status')
@section('content')

<div class="mb-6">
    <h2 class="text-lg font-semibold text-gray-800">UniTime Data Upload</h2>
</div>

<div class="grid grid-cols-3 gap-4 mb-6">
    <div class="bg-white rounded-xl border {{ $results['teachers'] ? 'border-green-200' : 'border-red-200' }} p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500 mb-1">Teachers/Staff</div>
                <div class="text-lg font-semibold {{ $results['teachers'] ? 'text-green-600' : 'text-red-600' }}">
                    {{ $results['teachers'] ? '✓ Uploaded' : '✗ Failed' }}
                </div>
            </div>
            <i class="fas fa-users text-2xl {{ $results['teachers'] ? 'text-green-400' : 'text-red-400' }}"></i>
        </div>
    </div>

    <div class="bg-white rounded-xl border {{ $results['rooms'] ? 'border-green-200' : 'border-red-200' }} p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500 mb-1">Rooms/Buildings</div>
                <div class="text-lg font-semibold {{ $results['rooms'] ? 'text-green-600' : 'text-red-600' }}">
                    {{ $results['rooms'] ? '✓ Uploaded' : '✗ Failed' }}
                </div>
            </div>
            <i class="fas fa-building text-2xl {{ $results['rooms'] ? 'text-green-400' : 'text-red-400' }}"></i>
        </div>
    </div>

    <div class="bg-white rounded-xl border {{ $results['classes'] ? 'border-green-200' : 'border-red-200' }} p-4">
        <div class="flex items-center justify-between">
            <div>
                <div class="text-xs text-gray-500 mb-1">Classes/Offerings</div>
                <div class="text-lg font-semibold {{ $results['classes'] ? 'text-green-600' : 'text-red-600' }}">
                    {{ $results['classes'] ? '✓ Uploaded' : '✗ Failed' }}
                </div>
            </div>
            <i class="fas fa-book text-2xl {{ $results['classes'] ? 'text-green-400' : 'text-red-400' }}"></i>
        </div>
    </div>
</div>

<div class="bg-white rounded-xl border border-gray-200 p-5 mb-6">
    <h3 class="text-sm font-semibold text-gray-800 mb-4">Upload Summary</h3>
    
    @if($results['teachers'] && $results['rooms'] && $results['classes'])
        <div class="bg-green-50 border border-green-200 text-green-700 px-4 py-3 rounded-lg mb-4">
            <i class="fas fa-check-circle"></i> All data successfully uploaded to UniTime!
        </div>
        <p class="text-sm text-gray-600 mb-4">
            Your Rivervale Primary School data has been uploaded to UniTime. You can now:
        </p>
        <ul class="text-sm text-gray-600 space-y-2 mb-4">
            <li><i class="fas fa-check text-green-600"></i> 8 Teachers/Staff members</li>
            <li><i class="fas fa-check text-green-600"></i> 8 Rooms across 6 buildings</li>
            <li><i class="fas fa-check text-green-600"></i> 8 Classes with assignments</li>
        </ul>
        <p class="text-sm text-gray-600">
            Log in to UniTime at <a href="http://localhost:8080/UniTime" target="_blank" class="text-blue-600 hover:underline">http://localhost:8080/UniTime</a> 
            to generate timetables using the imported data.
        </p>
    @else
        <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg">
            <i class="fas fa-exclamation-circle"></i> Some uploads failed. Please check:
        </div>
        <ul class="text-sm text-gray-600 space-y-2 mt-4">
            @if(!$results['teachers'])
                <li><i class="fas fa-times text-red-600"></i> Teachers/Staff upload failed</li>
            @endif
            @if(!$results['rooms'])
                <li><i class="fas fa-times text-red-600"></i> Rooms/Buildings upload failed</li>
            @endif
            @if(!$results['classes'])
                <li><i class="fas fa-times text-red-600"></i> Classes/Offerings upload failed</li>
            @endif
        </ul>
        <p class="text-sm text-gray-600 mt-4">
            <strong>Troubleshooting:</strong>
        </p>
        <ul class="text-sm text-gray-600 space-y-1 mt-2">
            <li>✓ Check if UniTime is running: <a href="http://localhost:8080/UniTime" target="_blank" class="text-blue-600 hover:underline">http://localhost:8080/UniTime</a></li>
            <li>✓ Verify admin username/password in .env (UNITIME_USERNAME & UNITIME_PASSWORD)</li>
            <li>✓ Check Laravel logs: <code class="bg-gray-100 px-2 py-1 rounded">storage/logs/laravel.log</code></li>
            <li>✓ Try manual download and upload via UniTime Data Exchange</li>
        </ul>
    @endif
</div>

<div class="grid grid-cols-3 gap-4">
    <a href="/dashboard" class="text-center bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-md">
        <i class="fas fa-home"></i> Dashboard
    </a>
    <a href="/unitime/download/teachers" class="text-center bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
        <i class="fas fa-download"></i> Download Teachers XML
    </a>
    <a href="/unitime/download/rooms" class="text-center bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-md">
        <i class="fas fa-download"></i> Download Rooms XML
    </a>
</div>

@endsection
