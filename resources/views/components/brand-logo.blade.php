@props(['size' => 28])

<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" {{ $attributes->merge(['class' => 'flex-shrink-0']) }}>
    <rect width="32" height="32" rx="7" fill="#FFFFFF"/>
    <path d="M8.5 9.2C8.5 8.53726 9.03726 8 9.7 8H22.3C22.9627 8 23.5 8.53726 23.5 9.2V10.8C23.5 11.4627 22.9627 12 22.3 12H12.7V14.3H19.3C19.9627 14.3 20.5 14.8373 20.5 15.5V17.1C20.5 17.7627 19.9627 18.3 19.3 18.3H12.7V22.8C12.7 23.4627 12.1627 24 11.5 24H9.7C9.03726 24 8.5 23.4627 8.5 22.8V9.2Z" fill="#09090B"/>
    <rect x="18.3" y="19.6" width="5.2" height="4.4" rx="1.2" fill="#09090B"/>
</svg>
