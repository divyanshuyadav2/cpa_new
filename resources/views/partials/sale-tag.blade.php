{{-- Sale-type tag. $type: 'rx' = licensed retailers only; anything else = open to everyone. $class: extra utility classes. --}}
@if(($type ?? 'rx') === 'rx')
    <span class="inline-block text-[8px] font-bold text-amber-700 bg-amber-50 border border-amber-200/80 rounded px-1.5 py-0.5 {{ $class ?? '' }}">For Licensed Retailers Only</span>
@else
    <span class="inline-block text-[8px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 rounded px-1.5 py-0.5 {{ $class ?? '' }}">&#10004; Available to everyone</span>
@endif
