<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 22 22" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" 
    @if(isset($attributes) && $attributes->isNotEmpty()){{ $attributes }}@endif>
  <!-- Верхний ползунок -->
  <line x1="3" y1="5.5" x2="6" y2="5.5" />
  <circle cx="8" cy="5.5" r="2" />
  <line x1="10" y1="5.5" x2="19" y2="5.5" />

  <!-- Средний ползунок -->
  <line x1="3" y1="11" x2="12" y2="11" />
  <circle cx="14" cy="11" r="2" />
  <line x1="16" y1="11" x2="19" y2="11" />

  <!-- Нижний ползунок -->
  <line x1="3" y1="16.5" x2="7.5" y2="16.5" />
  <circle cx="9.5" cy="16.5" r="2" />
  <line x1="11.5" y1="16.5" x2="19" y2="16.5" />
</svg>