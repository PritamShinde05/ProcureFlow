@props(['title' => 'No records found', 'description' => 'There are currently no items matching this view.'])

<div class="bg-white border border-slate-200 rounded-md px-6 py-10 text-center">
    <p class="text-sm font-medium text-slate-900">{{ $title }}</p>
    <p class="text-xs text-slate-500 mt-1">{{ $description }}</p>
    @if(isset($action))
        <div class="mt-4">{{ $action }}</div>
    @endif
</div>
