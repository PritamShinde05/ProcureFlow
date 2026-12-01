<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 Not Found — ProcureFlow</title>
    @vite(['resources/css/app.css'])
</head>
<body class="h-full flex items-center justify-center p-6 text-slate-900">
<div class="max-w-md w-full bg-white border border-slate-200 rounded-md p-8 text-center">
    <div class="text-xs font-semibold uppercase tracking-widest text-slate-500">404 Not Found</div>
    <h1 class="mt-2 text-lg font-semibold">Record Not Found</h1>
    <p class="mt-2 text-sm text-slate-600">The requested record does not exist or is not accessible in your workspace.</p>
    <a href="{{ url('/') }}" class="mt-5 inline-block px-4 py-2 bg-[#14213D] text-white text-sm font-medium rounded">Return to Workspace</a>
</div>
</body>
</html>
