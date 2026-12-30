import './bootstrap';
import { signatureCapture } from './topaz-signature';

document.addEventListener('alpine:init', () => {
    window.Alpine.data('signatureCapture', () => signatureCapture());
});
