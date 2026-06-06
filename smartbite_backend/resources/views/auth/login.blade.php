<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SmartBite Admin Login</title>
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #F4F6F8; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen">
    <div class="bg-white p-8 rounded-2xl shadow-sm border border-gray-200 w-full max-w-md">
        <div class="text-center mb-8">
            <img src="{{ asset('images/smartbite_logo.png') }}" alt="SmartBite Logo" class="h-40 mx-auto mb-4 object-contain">
            <p class="text-gray-500 text-sm mt-1">Enter your User ID and Password</p>
        </div>
        
        <form action="{{ url('/dashboard') }}" method="GET">
            <div class="mb-5">
                <label class="block text-sm font-semibold text-gray-700 mb-2">User ID</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="bi bi-person"></i>
                    </span>
                    <input type="text" name="user_id" required class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0D6EFD] focus:border-transparent">
                </div>
            </div>
            
            <div class="mb-8">
                <label class="block text-sm font-semibold text-gray-700 mb-2">Password</label>
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="bi bi-lock"></i>
                    </span>
                    <input type="password" name="password" required class="w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-[#0D6EFD] focus:border-transparent">
                </div>
            </div>
            
            <button type="submit" class="w-full bg-[#0D6EFD] hover:bg-blue-700 text-white font-bold py-3 px-4 rounded-lg transition duration-200">
                LOGIN
            </button>
        </form>
    </div>
</body>
</html>
