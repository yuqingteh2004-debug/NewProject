<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Rivervale - Secure Login</title>
    <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
</head>
<body class="bg-gray-100 flex items-center justify-center h-screen">
    <div class="bg-white p-8 rounded-xl shadow-md w-96">
        <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">Rivervale Login</h2>
        
        @if($errors->any())
            <div class="mb-4 p-3 bg-red-100 text-red-700 text-sm rounded-lg">
                {{ $errors->first() }}
            </div>
        @endif

        <form action="/login" method="POST" class="flex flex-col gap-4">
            @csrf
            <div>
                <label class="block text-sm font-semibold text-gray-600 mb-1">Email Address</label>
                <input type="email" name="email" required class="w-full border rounded-lg p-2 bg-gray-50 text-gray-800 outline-none focus:border-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-semibold text-gray-600 mb-1">Password</label>
                <input type="password" name="password" required class="w-full border rounded-lg p-2 bg-gray-50 text-gray-800 outline-none focus:border-emerald-500">
            </div>
            <button type="submit" class="bg-emerald-600 text-white p-2 rounded-lg font-bold hover:bg-emerald-700 transition mt-2">Sign In</button>
        </form>
    </div>
</body>
</html>
