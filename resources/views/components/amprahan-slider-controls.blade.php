<div class="mt-3 flex items-center justify-between gap-3">
    <p class="text-xs text-gray-500">Geser ke samping untuk melihat {{ $sliderLabel }} lainnya.</p>
    <div class="flex gap-2">
        <button type="button" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-blue-700 hover:bg-blue-50" aria-label="Geser {{ $sliderLabel }} ke kiri" aria-controls="{{ $sliderId }}" data-amprahan-slide="-1"><i class="fas fa-chevron-left" aria-hidden="true"></i></button>
        <button type="button" class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-blue-700 hover:bg-blue-50" aria-label="Geser {{ $sliderLabel }} ke kanan" aria-controls="{{ $sliderId }}" data-amprahan-slide="1"><i class="fas fa-chevron-right" aria-hidden="true"></i></button>
    </div>
</div>
@once
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-amprahan-slide]').forEach(button => {
        button.addEventListener('click', () => {
            const slider = document.getElementById(button.getAttribute('aria-controls'));
            if (!slider) return;
            slider.scrollBy({ left: Number(button.dataset.amprahanSlide) * slider.clientWidth * 0.8, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth' });
        });
    });
    document.querySelectorAll('.amprahan-category-grid').forEach(slider => {
        const selected = slider.querySelector('.is-selected');
        if (selected) slider.scrollLeft = selected.offsetLeft - slider.offsetLeft - 3;
    });
});
</script>
@endpush
@endonce
