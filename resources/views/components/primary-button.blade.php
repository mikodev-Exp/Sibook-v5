<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center px-5 py-2.5 theme-btn-primary rounded-xl font-semibold text-sm transition']) }}>
    {{ $slot }}
</button>
