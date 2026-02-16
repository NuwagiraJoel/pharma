@php
    $whatsappEnabled = \App\Modules\Ecommerce\Models\EcommerceSetting::get('whatsapp_enabled', '1');
    $whatsappNumber = \App\Modules\Ecommerce\Models\EcommerceSetting::get('whatsapp_number', '');
    $whatsappMessage = \App\Modules\Ecommerce\Models\EcommerceSetting::get('whatsapp_message', 'Hello! I have a question about your products.');
    
    // Check if enabled (handle both string '1' and boolean true)
    $isEnabled = ($whatsappEnabled == '1' || $whatsappEnabled === true || $whatsappEnabled === 1);
    $hasNumber = !empty(trim($whatsappNumber));
@endphp

@if($isEnabled && $hasNumber)
@php
    // Clean WhatsApp number (remove spaces, dashes, etc.)
    $cleanNumber = preg_replace('/[^0-9+]/', '', $whatsappNumber);
    // Ensure it starts with + or add country code
    if (!str_starts_with($cleanNumber, '+')) {
        $cleanNumber = '+' . $cleanNumber;
    }
    // URL encode the message
    $encodedMessage = urlencode($whatsappMessage);
    $whatsappUrl = 'https://wa.me/' . $cleanNumber . '?text=' . $encodedMessage;
@endphp
<a href="{{ $whatsappUrl }}" 
   target="_blank" 
   rel="noopener noreferrer"
   class="fixed bottom-6 right-6 z-50 bg-green-500 hover:bg-green-600 text-white rounded-full p-4 shadow-lg hover:shadow-xl transition-all duration-300 transform hover:scale-110 group"
   aria-label="Contact us on WhatsApp"
   title="Chat with us on WhatsApp">
    <i class="fab fa-whatsapp text-3xl"></i>
</a>
<style>
    /* WhatsApp button animation */
    @keyframes whatsapp-pulse {
        0%, 100% {
            box-shadow: 0 0 0 0 rgba(37, 211, 102, 0.7);
        }
        50% {
            box-shadow: 0 0 0 10px rgba(37, 211, 102, 0);
        }
    }
    .fixed.bottom-6.right-6 {
        animation: whatsapp-pulse 2s infinite;
    }
    @media (max-width: 640px) {
        .fixed.bottom-6.right-6 {
            bottom: 1rem;
            right: 1rem;
            padding: 0.75rem;
        }
        .fixed.bottom-6.right-6 i {
            font-size: 1.5rem;
        }
    }
</style>
@endif

