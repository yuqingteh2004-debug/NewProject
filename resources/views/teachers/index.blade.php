@extends('layouts.app')
@section('title', 'Teachers')
@section('content')

@php
$teachers = [
    ['name'=>'En. Hafiz bin Abdullah','subject'=>'Mathematics','role'=>'HOD','cap'=>2,'status'=>'available'],
    ['name'=>'Pn. Aida binti Karim','subject'=>'English','role'=>'Teacher','cap'=>3,'status'=>'available'],
    ['name'=>'Pn. Siti Rahimah','subject'=>'Mathematics','role'=>'Teacher','cap'=>3,'status'=>'absent'],
    ['name'=>'Pn. Kavitha Subramaniam','subject'=>'Science','role'=>'Teacher','cap'=>3,'status'=>'available'],
    ['name'=>'Mr. David Lim','subject'=>'English','role'=>'Teacher','cap'=>3,'status'=>'absent'],
    ['name'=>'En. Farid Iskandar','subject'=>'Malay','role'=>'Teacher','cap'=>3,'status'=>'available'],
    ['name'=>'En. Rajan Pillai','subject'=>'Science','role'=>'Teacher','cap'=>3,'status'=>'duty'],
    ['name'=>'Pn. Norzila Hamid','subject'=>'Malay','role'=>'HOD','cap'=>2,'status'=>'training'],
    ['name'=>'Pn. Lee Mei Ling','subject'=>'Art','role'=>'Teacher','cap'=>3,'status'=>'available'],
    ['name'=>'En. Rizal Mansor','subject'=>'PE','role'=>'Teacher','cap'=>3,'status'=>'available'],
    ['name'=>'Pn. Rashidah Omar','subject'=>'English','role'=>'KP','cap'=>1,'status'=>'available'],
    ['name'=>'En. Shahril Azhar','subject'=>'PE','role'=>'Teacher','cap'=>3,'status'=>'available'],
];
$search = request('search','');
$filtered = array_filter($teachers, fn($t) => !$search || stripos($t['name'],$search)!==false || stripos($t['subject'],$search)!==false);
@endphp

<div class="flex items-center justify-between mb-5">
    <form method="GET" class="flex gap-3">
        <input type="text" name="search" placeholder="Search teacher or subject..." value="{{ $search }}"
            class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm w-64 focus:outline-none focus:ring-2 focus:ring-blue-300">
        <select name="status" onchange="this.form.submit()" class="border border-gray-300 rounded-lg px-3 py-1.5 text-sm focus:outline-none focus:ring-2 focus:ring-blue-300">
            <option value="">All status</option>
            <option value="available">Available</option>
            <option value="absent">Absent</option>
        </select>
        <button type="submit" class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm px-3 py-1.5 rounded-lg">Search</button>
    </form>
    <a href="/teachers/create" class="bg-blue-500 hover:bg-blue-600 text-white text-sm px-4 py-1.5 rounded-lg flex items-center gap-2">
        <i class="fas fa-plus"></i> Add teacher
    </a>
</div>

<div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
    <div class="px-5 py-3.5 border-b border-gray-100 flex items-center justify-between">
        <h2 class="text-sm font-semibold text-gray-800">All teachers</h2>
        <span class="text-xs bg-gray-100 text-gray-500 px-2.5 py-1 rounded-full">{{ count($filtered) }} staff</span>
    </div>
    <table class="w-full">
        <thead class="bg-gray-50">
            <tr>
                <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500">Teacher</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500">Subject</th>
                <th class="text-left px-5 py-3 text-xs font-semibold text-gray-500">Role</th>
                <th class="text-center px-5 py-3 text-xs font-semibold text-gray-500">Relief cap/week</th>
                <th class="text-center px-5 py-3 text-xs font-semibold text-gray-500">Status</th>
                <th class="text-center px-5 py-3 text-xs font-semibold text-gray-500">Actions</th>
            </tr>
        </thead>
        <tbody>
            @foreach($filtered as $t)
            <tr class="border-t border-gray-100 hover:bg-gray-50">
                <td class="px-5 py-3">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 text-xs font-semibold flex items-center justify-center shrink-0">
                            {{ strtoupper(substr($t['name'],0,1)) }}{{ strtoupper(substr(explode(' ',trim(explode('.',$t['name'])[1]??'x'))[0]??'x',0,1)) }}
                        </div>
                        <div class="text-sm font-medium text-gray-800">{{ $t['name'] }}</div>
                    </div>
                </td>
                <td class="px-5 py-3 text-sm text-gray-600">{{ $t['subject'] }}</td>
                <td class="px-5 py-3">
                    @if($t['role']==='HOD')
                        <span class="text-xs bg-purple-100 text-purple-700 px-2 py-0.5 rounded-full">HOD</span>
                    @elseif($t['role']==='KP')
                        <span class="text-xs bg-pink-100 text-pink-700 px-2 py-0.5 rounded-full">KP</span>
                    @else
                        <span class="text-xs bg-gray-100 text-gray-500 px-2 py-0.5 rounded-full">Teacher</span>
                    @endif
                </td>
                <td class="px-5 py-3 text-center text-sm text-gray-600">{{ $t['cap'] }}</td>
                <td class="px-5 py-3 text-center">
                    @if($t['status']==='available')
                        <span class="text-xs bg-green-100 text-green-700 px-2 py-0.5 rounded-full">Available</span>
                    @elseif($t['status']==='absent')
                        <span class="text-xs bg-red-100 text-red-700 px-2 py-0.5 rounded-full">Absent</span>
                    @elseif($t['status']==='duty')
                        <span class="text-xs bg-amber-100 text-amber-700 px-2 py-0.5 rounded-full">On duty</span>
                    @else
                        <span class="text-xs bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full">Training</span>
                    @endif
                </td>
                <td class="px-5 py-3 text-center">
                    <div class="flex gap-2 justify-center">
                        <a href="/teachers/view" class="text-xs border border-gray-300 text-gray-600 px-2.5 py-1 rounded-md hover:bg-gray-50">View</a>
                        <a href="/teachers/edit" class="text-xs border border-gray-300 text-gray-600 px-2.5 py-1 rounded-md hover:bg-gray-50">Edit</a>
                    </div>
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endsection
