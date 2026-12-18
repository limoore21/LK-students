@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-300 text-slate-900 focus:border-blue-900 focus:ring-blue-900 rounded-md shadow-sm']) }}>