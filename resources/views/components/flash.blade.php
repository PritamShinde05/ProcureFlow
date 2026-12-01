@if(session('success'))
    <div class="mb-4 rounded-md bg-emerald-50 border border-emerald-200 px-4 py-3 text-sm text-emerald-900">
        {{ session('success') }}
    </div>
@endif

@if(session('status'))
    <div class="mb-4 rounded-md bg-sky-50 border border-sky-200 px-4 py-3 text-sm text-sky-900">
        {{ session('status') }}
    </div>
@endif

@if($errors->any())
    <div class="mb-4 rounded-md bg-rose-50 border border-rose-200 px-4 py-3 text-sm text-rose-900">
        <div class="font-semibold mb-1">Please review the following errors:</div>
        <ul class="list-disc pl-5 space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif
