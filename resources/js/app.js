import './bootstrap';
import { createApp } from 'vue';
import PricingSimulator from './components/PricingSimulator.vue';

const element = document.getElementById('app');

if (element) {
    const defaults = JSON.parse(element.dataset.pricingDefaults ?? '{}');
    const paymentMethods = JSON.parse(element.dataset.pricingPaymentMethods ?? '{}');

    window.paymentMethods = paymentMethods ?? {};

    createApp(PricingSimulator, {
        defaults,
        paymentMethods: window.paymentMethods,
    }).mount(element);
}
