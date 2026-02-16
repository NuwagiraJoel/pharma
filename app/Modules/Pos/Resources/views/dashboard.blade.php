<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    @php
    $companyName = \App\Models\Setting::get('company_name', config('app.name', 'Pharmacy Management System'));
    $favicon = \App\Models\Setting::get('favicon');
    @endphp
    <title>{{ $companyName }} - POS</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $faviconUrl = \App\Helpers\AssetHelper::publicStorageUrl($favicon);
    @endphp
    @if($faviconUrl)
    <link rel="icon" type="image/png" href="{{ $faviconUrl }}">
    @else
    <link rel="icon" type="image/svg+xml"
        href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>💊</text></svg>">
    @endif

    <link rel="manifest" href="{{ route('manifest.json') }}">
    <meta name="theme-color" content="#9C27B0">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $companyName }}">

    <script>
        // Register Service Worker for PWA
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/service-worker.js')
                    .then((registration) => {
                    })
                    .catch((registrationError) => {
                    });
            });
        }
    </script>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%);
            height: 100vh;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            margin: 0;
            padding: 0;
        }

        .pos-header {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            padding: 8px 15px;
            border-bottom: 3px solid #9C27B0;
            display: flex;
            align-items: center;
            gap: 15px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
            backdrop-filter: blur(10px);
            flex-shrink: 0;
        }

        .search-container {
            flex: 1;
            position: relative;
        }

        .search-input {
            width: 100%;
            padding: 8px 35px 8px 12px;
            border: 2px solid #E0E0E0;
            border-radius: 8px;
            font-size: 13px;
            transition: all 0.3s ease;
            background: #fafafa;
        }

        .search-input:focus {
            outline: none;
            border-color: #9C27B0;
            background: #fff;
            box-shadow: 0 0 0 3px rgba(156, 39, 176, 0.1);
        }

        .search-icon {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9C27B0;
            font-size: 18px;
            cursor: pointer;
            transition: transform 0.2s ease;
        }

        .search-container:hover .search-icon {
            transform: translateY(-50%) scale(1.1);
        }

        .select-vendor,
        .select-customer {
            padding: 8px 12px;
            border: 2px solid #E0E0E0;
            border-radius: 8px;
            font-size: 13px;
            background: #fff;
            cursor: pointer;
            transition: all 0.3s ease;
            min-width: 130px;
        }

        .select-vendor:focus,
        .select-customer:focus {
            outline: none;
            border-color: #9C27B0;
            box-shadow: 0 0 0 3px rgba(156, 39, 176, 0.1);
        }

        .btn-add-customer {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(33, 150, 243, 0.3);
            white-space: nowrap;
        }

        .btn-add-customer:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(33, 150, 243, 0.4);
        }

        .btn-add-customer:active {
            transform: translateY(0);
        }

        .btn-keyboard-shortcut {
            background: linear-gradient(135deg, #FF9800 0%, #F57C00 100%);
            color: white;
            border: none;
            width: 40px;
            height: 40px;
            border-radius: 8px;
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(255, 152, 0, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            flex-shrink: 0;
        }

        .btn-keyboard-shortcut:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(255, 152, 0, 0.4);
        }

        .btn-keyboard-shortcut:active {
            transform: translateY(0);
        }

        .pos-main {
            display: grid;
            grid-template-columns: 2fr 1fr;
            flex: 1;
            min-height: 0;
            gap: 0;
            overflow: hidden;
        }

        .recent-orders-header {
            background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%);
            color: white;
            padding: 15px 20px;
            font-weight: 700;
            font-size: 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .recent-orders-header a {
            color: white;
            font-size: 12px;
            text-decoration: underline;
            opacity: 0.9;
        }

        .recent-orders-header a:hover {
            opacity: 1;
        }

        .order-filters {
            display: flex;
            gap: 8px;
            padding: 12px 15px;
            background: #f8f9fa;
            border-bottom: 2px solid #E0E0E0;
        }

        .filter-btn {
            padding: 6px 12px;
            border: 2px solid #E0E0E0;
            background: white;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
            color: #666;
        }

        .filter-btn:hover {
            border-color: #2196F3;
            color: #2196F3;
        }

        .filter-btn.active {
            background: #FFC107;
            border-color: #FFC107;
            color: #212121;
        }

        .filter-btn.sales-active {
            background: white;
            border-color: #4CAF50;
            color: #4CAF50;
        }

        .orders-list {
            flex: 1;
            overflow-y: auto;
            padding: 10px;
        }

        .orders-list::-webkit-scrollbar {
            width: 6px;
        }

        .orders-list::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .orders-list::-webkit-scrollbar-thumb {
            background: #2196F3;
            border-radius: 10px;
        }

        .order-item {
            padding: 12px;
            margin-bottom: 8px;
            background: #f8f9fa;
            border-radius: 8px;
            border-left: 3px solid transparent;
            transition: all 0.2s ease;
            cursor: pointer;
        }

        .order-item:hover {
            background: #e9ecef;
            transform: translateX(3px);
        }

        .order-item.sale {
            border-left-color: #4CAF50;
        }

        .order-item.purchase {
            border-left-color: #2196F3;
        }

        .order-item.return {
            border-left-color: #F44336;
        }

        .order-item-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 6px;
        }

        .order-invoice {
            font-weight: 700;
            font-size: 13px;
            color: #212121;
        }

        .order-date {
            font-size: 11px;
            color: #666;
        }

        .order-amount {
            font-weight: 700;
            font-size: 14px;
            color: #212121;
            margin: 6px 0;
        }

        .order-action {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 8px;
            padding-top: 8px;
            border-top: 1px solid #E0E0E0;
        }

        .sale-now-link {
            color: #2196F3;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: color 0.2s;
        }

        .sale-now-link:hover {
            color: #1976D2;
            text-decoration: underline;
        }

        .no-orders {
            text-align: center;
            padding: 40px 20px;
            color: #999;
            font-size: 14px;
        }

        .products-section {
            background: linear-gradient(to bottom, #ffffff 0%, #fafafa 100%);
            padding: 25px;
            overflow-y: auto;
            border-right: 3px solid #E0E0E0;
        }

        .products-section::-webkit-scrollbar {
            width: 8px;
        }

        .products-section::-webkit-scrollbar-track {
            background: #f1f1f1;
            border-radius: 10px;
        }

        .products-section::-webkit-scrollbar-thumb {
            background: #9C27B0;
            border-radius: 10px;
        }

        .products-section::-webkit-scrollbar-thumb:hover {
            background: #7B1FA2;
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .product-card {
            background: linear-gradient(135deg, #ffffff 0%, #f8f9fa 100%);
            border-radius: 12px;
            padding: 18px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
            position: relative;
            overflow: hidden;
            animation: fadeInUp 0.4s ease-out backwards;
        }

        .product-card:nth-child(1) {
            animation-delay: 0.05s;
        }

        .product-card:nth-child(2) {
            animation-delay: 0.1s;
        }

        .product-card:nth-child(3) {
            animation-delay: 0.15s;
        }

        .product-card:nth-child(4) {
            animation-delay: 0.2s;
        }

        .product-card:nth-child(5) {
            animation-delay: 0.25s;
        }

        .product-card:nth-child(6) {
            animation-delay: 0.3s;
        }

        .product-card:nth-child(7) {
            animation-delay: 0.35s;
        }

        .product-card:nth-child(8) {
            animation-delay: 0.4s;
        }

        .product-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, #4CAF50, #8BC34A);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px) scale(1.02);
            box-shadow: 0 8px 24px rgba(76, 175, 80, 0.25);
            border-color: #4CAF50;
        }

        .product-card:hover::before {
            transform: scaleX(1);
        }

        .product-card:active {
            transform: translateY(-2px) scale(1.01);
        }

        .product-image {
            width: 90px;
            height: 90px;
            background: linear-gradient(135deg, #E3F2FD 0%, #BBDEFB 100%);
            border-radius: 12px;
            margin: 0 auto 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            overflow: hidden;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .product-card:hover .product-image {
            transform: scale(1.1) rotate(2deg);
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
        }

        .product-image img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            padding: 8px;
        }

        .product-qty {
            position: absolute;
            top: -6px;
            right: -6px;
            background: linear-gradient(135deg, #FF9800 0%, #F57C00 100%);
            color: white;
            border-radius: 50%;
            width: 28px;
            height: 28px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            font-weight: bold;
            box-shadow: 0 2px 8px rgba(255, 152, 0, 0.4);
            z-index: 10;
            border: 2px solid white;
        }

        .product-name {
            font-size: 13px;
            font-weight: 600;
            color: #212121;
            margin-bottom: 8px;
            line-height: 1.4;
            min-height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .product-price {
            font-size: 16px;
            font-weight: 700;
            color: #4CAF50;
            background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%);
            padding: 6px 12px;
            border-radius: 20px;
            display: inline-block;
        }

        .cart-section {
            background: #fff;
            display: flex;
            flex-direction: column;
            height: calc(100vh - 80px);
            overflow-y: auto;
            overflow-x: hidden;
        }

        .cart-header {
            background: linear-gradient(135deg, #9C27B0 0%, #7B1FA2 100%);
            color: white;
            padding: 15px 20px;
            font-weight: 700;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 1px;
            box-shadow: 0 2px 8px rgba(156, 39, 176, 0.3);
            position: sticky;
            top: 0;
            z-index: 20;
            flex-shrink: 0;
        }

        .cart-table-container {
            background: #fafafa;
            overflow: visible;
            position: relative;
        }

        .cart-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
        }

        .cart-table thead {
            background: #F5F5F5;
            position: sticky;
            top: 0;
            z-index: 15;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }

        .cart-table th {
            padding: 12px 8px;
            text-align: left;
            font-weight: 700;
            font-size: 11px;
            color: #555;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border-bottom: 2px solid #E0E0E0;
            background: #f8f9fa;
        }

        .cart-table td {
            padding: 12px 8px;
            border-bottom: 1px solid #F0F0F0;
            font-size: 13px;
            vertical-align: middle;
        }

        .cart-table tbody tr {
            transition: background 0.2s ease;
        }

        .cart-table tbody tr:hover {
            background: #F5F5F5;
        }

        .qty-input {
            width: 55px;
            padding: 6px;
            border: 2px solid #E0E0E0;
            border-radius: 6px;
            text-align: center;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .qty-input:focus {
            outline: none;
            border-color: #9C27B0;
            box-shadow: 0 0 0 2px rgba(156, 39, 176, 0.1);
        }

        .discount-input {
            width: 55px;
            padding: 6px;
            border: 2px solid #E0E0E0;
            border-radius: 6px;
            text-align: center;
            font-size: 11px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .discount-input:focus {
            outline: none;
            border-color: #FF9800;
            box-shadow: 0 0 0 2px rgba(255, 152, 0, 0.1);
        }

        .btn-remove {
            background: linear-gradient(135deg, #F44336 0%, #D32F2F 100%);
            color: white;
            border: none;
            padding: 6px 10px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 12px;
            font-weight: 600;
            transition: all 0.2s ease;
            box-shadow: 0 2px 4px rgba(244, 67, 54, 0.3);
        }

        .btn-remove:hover {
            transform: scale(1.1);
            box-shadow: 0 3px 8px rgba(244, 67, 54, 0.4);
        }

        .cart-summary {
            padding: 20px;
            padding-bottom: 40px;
            background: linear-gradient(to bottom, #ffffff 0%, #fafafa 100%);
            border-top: 3px solid #E0E0E0;
            flex-shrink: 0;
            overflow-y: visible;
        }

        .cart-summary::-webkit-scrollbar {
            width: 6px;
        }

        .cart-summary::-webkit-scrollbar-track {
            background: #f1f1f1;
        }

        .cart-summary::-webkit-scrollbar-thumb {
            background: #9C27B0;
            border-radius: 10px;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 12px;
            font-size: 14px;
            padding: 8px 0;
        }

        .summary-row label {
            color: #555;
            font-weight: 600;
            font-size: 13px;
        }

        .summary-row .value {
            font-weight: 700;
            color: #212121;
            font-size: 15px;
        }

        .summary-input-group {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 12px;
            padding: 8px 0;
        }

        .summary-input-group label {
            font-size: 13px;
            color: #555;
            min-width: 140px;
            font-weight: 600;
        }

        .summary-input-group input,
        .summary-input-group select {
            padding: 8px;
            border: 2px solid #E0E0E0;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.2s ease;
        }

        .summary-input-group input:focus,
        .summary-input-group select:focus {
            outline: none;
            border-color: #9C27B0;
            box-shadow: 0 0 0 2px rgba(156, 39, 176, 0.1);
        }

        .summary-input-group input {
            width: 90px;
        }

        .grand-total {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 3px solid #9C27B0;
            font-size: 22px;
            font-weight: 700;
            color: #9C27B0;
            background: linear-gradient(135deg, #F3E5F5 0%, #E1BEE7 100%);
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(156, 39, 176, 0.2);
        }

        .pos-footer {
            background: #9C27B0;
            padding: 10px 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            color: white;
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.2);
            position: relative;
            z-index: 100;
            min-height: 60px;
            flex-shrink: 0;
            margin: 0;
            border-radius: 0;
        }

        .footer-totals {
            display: flex;
            gap: 25px;
            align-items: center;
        }

        .footer-total-item {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .footer-total-label {
            font-size: 12px;
            font-weight: 600;
            opacity: 0.95;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            white-space: nowrap;
        }

        .footer-total-value {
            background: rgba(255, 255, 255, 0.15);
            padding: 8px 15px;
            border-radius: 6px;
            font-size: 18px;
            font-weight: 800;
            line-height: 1;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            min-height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
        }

        .footer-input {
            background: white;
            color: #212121;
            border: none;
            padding: 8px 12px;
            border-radius: 6px;
            font-size: 16px;
            font-weight: 700;
            width: 150px;
            height: 40px;
            transition: all 0.3s ease;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.15);
            box-sizing: border-box;
        }

        .footer-input:focus {
            outline: none;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            transform: translateY(-2px);
        }

        .footer-input[readonly] {
            background: #f5f5f5;
            cursor: not-allowed;
        }

        .payment-buttons {
            display: flex;
            gap: 10px;
            align-items: center;
            justify-content: flex-end;
            flex-wrap: wrap;
        }

        .payment-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            text-transform: uppercase;
            letter-spacing: 0.5px;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.25);
            position: relative;
            overflow: hidden;
            min-width: 120px;
            height: 42px;
            display: flex;
            align-items: center;
            justify-content: center;
            white-space: nowrap;
        }

        .payment-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.25);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }

        .payment-btn:hover::before {
            width: 300px;
            height: 300px;
        }

        .payment-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
        }

        .payment-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
        }

        .payment-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
            transform: none !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2) !important;
        }

        .btn-full-paid {
            background: #FF9800;
            color: white;
        }

        .btn-full-paid:hover {
            background: #FB8C00;
        }

        .btn-cash {
            background: #4CAF50;
            color: white;
        }

        .btn-cash:hover {
            background: #43A047;
        }

        .btn-mfs {
            background: #03A9F4;
            color: white;
        }

        .btn-mfs:hover {
            background: #0288D1;
        }

        .btn-card {
            background: #9C27B0;
            color: white;
        }

        .btn-card:hover {
            background: #7B1FA2;
        }

        .btn-due {
            background: #f59e0b;
            color: white;
        }

        .btn-due:hover {
            background: #d97706;
        }

        .empty-cart {
            text-align: center;
            padding: 80px 40px;
            color: #999;
            font-size: 16px;
            font-weight: 500;
            background: linear-gradient(135deg, #fafafa 0%, #f5f5f5 100%);
            border-radius: 12px;
            margin: 30px 20px;
            border: 2px dashed #E0E0E0;
        }

        .empty-cart::before {
            content: '🛒';
            display: block;
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }

        .section-title {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 15px;
            color: #212121;
            background: linear-gradient(135deg, #9C27B0 0%, #7B1FA2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        #posMessage {
            margin-top: 15px;
            padding: 12px 16px;
            border-radius: 8px;
            display: none;
            font-size: 14px;
            font-weight: 600;
            animation: slideDown 0.3s ease-out;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .message-success {
            background: linear-gradient(135deg, #E8F5E9 0%, #C8E6C9 100%);
            color: #1B5E20;
            border: 2px solid #4CAF50;
        }

        .message-error {
            background: linear-gradient(135deg, #FFEBEE 0%, #FFCDD2 100%);
            color: #B71C1C;
            border: 2px solid #F44336;
        }

        .message-info {
            background: linear-gradient(135deg, #E3F2FD 0%, #BBDEFB 100%);
            color: #0D47A1;
            border: 2px solid #2196F3;
        }

        .keyboard-shortcut-btn {
            position: fixed;
            bottom: 100px;
            right: 30px;
            background: linear-gradient(135deg, #FF9800 0%, #F57C00 100%);
            color: white;
            border: none;
            width: 56px;
            height: 56px;
            border-radius: 50%;
            font-size: 24px;
            cursor: pointer;
            box-shadow: 0 4px 16px rgba(255, 152, 0, 0.4);
            z-index: 999;
            transition: all 0.3s ease;
            display: none;
            /* Hidden on desktop, shown on mobile */
            align-items: center;
            justify-content: center;
        }

        .keyboard-shortcut-btn:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 20px rgba(255, 152, 0, 0.5);
        }

        @media (max-width: 768px) {
            .keyboard-shortcut-btn {
                display: flex;
                /* Show floating button on mobile */
            }

            .btn-keyboard-shortcut {
                display: none;
                /* Hide header button on mobile */
            }
        }

        .keyboard-shortcut-modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.6);
            z-index: 10000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }

        .keyboard-shortcut-content {
            background: white;
            padding: 30px;
            border-radius: 16px;
            max-width: 600px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.3);
        }

        .keyboard-shortcut-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 15px;
            border-bottom: 2px solid #E0E0E0;
        }

        .keyboard-shortcut-header h3 {
            font-size: 24px;
            font-weight: 700;
            color: #212121;
            margin: 0;
        }

        .keyboard-shortcut-close {
            background: #f5f5f5;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 50%;
            font-size: 20px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .keyboard-shortcut-close:hover {
            background: #e0e0e0;
            transform: rotate(90deg);
        }

        .shortcut-list {
            display: grid;
            gap: 15px;
        }

        .shortcut-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 15px;
            background: #f8f9fa;
            border-radius: 8px;
            transition: all 0.2s ease;
        }

        .shortcut-item:hover {
            background: #e9ecef;
            transform: translateX(5px);
        }

        .shortcut-description {
            font-size: 15px;
            font-weight: 500;
            color: #333;
        }

        .shortcut-keys {
            display: flex;
            gap: 6px;
            align-items: center;
        }

        .shortcut-key {
            background: #212121;
            color: white;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: 600;
            font-family: 'Courier New', monospace;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
            min-width: 32px;
            text-align: center;
        }

        .shortcut-key.plus {
            background: transparent;
            color: #666;
            font-size: 18px;
            padding: 0;
            box-shadow: none;
            min-width: auto;
        }

        /* Responsive Styles */
        @media (max-width: 1400px) {
            .pos-main {
                grid-template-columns: 2fr 1fr 300px;
            }
        }

        @media (max-width: 1200px) {
            .pos-main {
                grid-template-columns: 1fr 400px;
            }

            .product-grid {
                grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            }

            .product-image {
                width: 70px;
                height: 70px;
            }
        }

        @media (max-width: 992px) {
            .pos-main {
                grid-template-columns: 1fr;
                grid-template-rows: auto auto auto;
            }

            .recent-orders-section {
                border-left: none;
                border-top: 3px solid #E0E0E0;
                max-height: 300px;
            }

            .cart-section {
                max-height: 400px;
            }

            .pos-footer {
                flex-direction: column;
                gap: 10px;
            }

            .footer-totals {
                width: 100%;
                justify-content: space-between;
            }

            .payment-buttons {
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                gap: 10px;
                justify-items: stretch;
            }
            
            .payment-btn {
                width: 100%;
                min-width: 100%;
            }
        }

        @media (max-width: 768px) {
            .pos-main {
                grid-template-columns: 1.5fr 1fr;
            }
        }

        @media (max-width: 768px) {
            body {
                overflow-y: auto;
                height: auto;
            }

            .pos-header {
                flex-wrap: wrap;
                padding: 12px 15px;
                gap: 10px;
            }

            .search-container {
                width: 100%;
                order: 1;
            }

            .select-vendor,
            .select-customer {
                flex: 1;
                min-width: 120px;
            }

            .btn-add-customer {
                width: 100%;
                order: 2;
            }

            .pos-main {
                grid-template-columns: 1fr;
                height: auto;
                min-height: calc(100vh - 220px);
            }

            .products-section {
                border-right: none;
                border-bottom: 3px solid #E0E0E0;
                padding: 15px;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                gap: 15px;
            }

            .product-image {
                width: 70px;
                height: 70px;
            }

            .product-name {
                font-size: 12px;
                min-height: 32px;
            }

            .product-price {
                font-size: 14px;
                padding: 4px 10px;
            }

            .cart-section {
                height: calc(100vh - 120px);
                display: flex;
                flex-direction: column;
                overflow-y: auto;
            }
            
            .cart-table-container {
                overflow: visible;
            }

            .cart-table {
                font-size: 11px;
            }

            .cart-table th,
            .cart-table td {
                padding: 6px 4px;
                font-size: 11px;
            }

            .qty-input,
            .discount-input {
                width: 45px;
                padding: 4px;
                font-size: 11px;
            }

            .cart-summary {
                padding: 15px;
            }

            .summary-row,
            .summary-input-group {
                margin-bottom: 10px;
                font-size: 12px;
            }

            .summary-input-group label {
                min-width: 120px;
                font-size: 12px;
            }

            .summary-input-group input,
            .summary-input-group select {
                width: 80px;
                padding: 6px;
                font-size: 12px;
            }

            .grand-total {
                font-size: 18px;
                padding: 12px;
            }

            .pos-footer {
                flex-direction: column;
                padding: 15px;
                gap: 15px;
                align-items: stretch;
                min-height: auto;
            }

            .footer-totals {
                flex-direction: column;
                gap: 15px;
                width: 100%;
            }

            .footer-total-item {
                width: 100%;
            }

            .footer-total-value {
                font-size: 24px;
                padding: 10px 15px;
            }

            .footer-input {
                width: 100%;
                font-size: 16px;
            }

            .payment-buttons {
                flex-direction: column;
                width: 100%;
                gap: 10px;
                justify-content: stretch;
            }

            .payment-btn {
                width: 100%;
                padding: 14px;
                font-size: 14px;
                min-width: 100%;
            }

            .keyboard-shortcut-btn {
                bottom: 20px;
                right: 20px;
                width: 50px;
                height: 50px;
                font-size: 20px;
            }

            .keyboard-shortcut-content {
                padding: 20px;
                max-height: 90vh;
            }

            .section-title {
                font-size: 18px;
            }
        }

        @media (max-width: 480px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
                gap: 10px;
            }

            .product-card {
                padding: 12px;
            }

            .product-image {
                width: 60px;
                height: 60px;
            }

            .product-name {
                font-size: 11px;
            }

            .product-price {
                font-size: 12px;
            }

            .cart-table {
                font-size: 10px;
            }

            .cart-table th,
            .cart-table td {
                padding: 4px 2px;
                font-size: 10px;
            }

            .qty-input,
            .discount-input {
                width: 40px;
                padding: 3px;
                font-size: 10px;
            }

            .summary-input-group {
                flex-wrap: wrap;
            }

            .summary-input-group label {
                width: 100%;
                margin-bottom: 5px;
            }

            .pos-header {
                padding: 10px;
            }
        }

        /* Tablet Responsive */
        @media (min-width: 481px) and (max-width: 768px) {
            .pos-main {
                grid-template-columns: 1fr;
            }

            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
            }

            .payment-buttons {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        /* Small Desktop */
        @media (min-width: 769px) and (max-width: 1024px) {
            .pos-main {
                grid-template-columns: 1.5fr 1fr;
            }
        }
    </style>
</head>

<body>
    {{-- Top Header --}}
    <div class="pos-header">
        <!-- Dashboard Icon -->
        <a href="{{ route('dashboard') }}"
            style="display: flex; align-items: center; gap: 6px; padding: 6px 12px; background: #FFC107; color: #212121; border-radius: 6px; font-weight: 600; font-size: 13px; text-decoration: none; transition: background 0.2s; flex-shrink: 0;"
            onmouseover="this.style.background='#FFB300'" onmouseout="this.style.background='#FFC107'"
            title="Go to Dashboard">
            <svg style="width: 16px; height: 16px;" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6">
                </path>
            </svg>
            <span>Dashboard</span>
        </a>

        <div class="search-container">
            <input type="text" id="productSearch" class="search-input" placeholder="🔍 Search here">
            <span class="search-icon">📋</span>
        </div>
        <select class="select-vendor" id="vendorSelect">
            <option value="">Select Vendor</option>
            @foreach($vendors as $vendor)
            <option value="{{ $vendor->id }}">{{ $vendor->name }} - {{ $vendor->company_name }}</option>
            @endforeach
        </select>
        <select class="select-customer" id="customerSelect">
            <option value="">Walking Customer</option>
            {{-- Customers are loaded via JavaScript to avoid duplicates --}}
        </select>
        <button class="btn-add-customer" id="btnAddCustomer">+ Add new customer</button>
        <button class="btn-keyboard-shortcut" id="keyboardShortcutBtnHeader" title="Keyboard Shortcuts">⌨️</button>
    </div>

    {{-- Main Content --}}
    <div class="pos-main">
        {{-- Products Section --}}
        <div class="products-section">
            <h3 class="section-title">Products</h3>
            <div class="products-grid" id="productsGrid">
                @foreach($products as $product)
                @php
                $batches = $product->availableBatchesFefo()->get();
                $totalStock = $batches->sum('stock');
                @endphp

                @if($batches->count() > 0)
                <div class="product-card" data-product-id="{{ $product->id }}" data-product-name="{{ $product->name }}"
                    data-product-price="{{ $product->price }}" data-search-text="{{ strtolower($product->name . ' ' . ($product->barcode ?? '') . ' ' . $product->batches->pluck('batch_no')->implode(' ')) }}">
                    <div class="product-image">
                        <img src="{{ asset('images/products/default-medicine.png') }}" alt="{{ $product->name }}"
                            onerror="this.src='data:image/svg+xml,%3Csvg xmlns=%27http://www.w3.org/2000/svg%27 viewBox=%270 0 100 100%27%3E%3Crect fill=%27%23E3F2FD%27 width=%27100%27 height=%27100%27/%3E%3Ctext x=%2750%27 y=%2750%27 font-size=%2750%27 text-anchor=%27middle%27 dominant-baseline=%27central%27%3E💊%3C/text%3E%3C/svg%3E'">
                        @if($totalStock > 0)
                        <span class="product-qty">{{ $totalStock }}</span>
                        @endif
                    </div>
                    <div class="product-name">{{ $product->name }}</div>
                    @php
                    $currency = \App\Models\Setting::get('currency', 'USD');
                    $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
                    @endphp
                    <div class="product-price">{{ $currencySymbol }}{{ number_format($product->price, 2) }}</div>
                </div>
                @endif
                @endforeach
            </div>
        </div>

        {{-- Cart Section --}}
        <div class="cart-section">
            <div class="cart-header">CART</div>

            <div class="cart-table-container">
                <table class="cart-table">
                    <thead>
                        <tr>
                            <th>MEDICINE</th>
                            <th>QUANTITY</th>
                            <th>PRICE</th>
                            <th>DISCOUNT%</th>
                            <th>TOTAL</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody id="cartBody">
                        <tr>
                            <td colspan="6" class="empty-cart">No items in cart</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @php
            $currency = \App\Models\Setting::get('currency', 'USD');
            $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
            $defaultVatPercent = \App\Models\Setting::get('default_vat_percent', 0);
            $defaultTaxPercent = \App\Models\Setting::get('default_tax_percent', 0);
            @endphp
            <div class="cart-summary">
                <div class="summary-row">
                    <label>Sub Total:</label>
                    <span class="value">{{ $currencySymbol }}<span id="subtotalText">0.00</span></span>
                </div>

                <div class="summary-input-group">
                    <label>Invoice Discount %:</label>
                    <select id="discountType" style="width: 80px;">
                        <option value="fixed">Fixed</option>
                        <option value="percent">Percent</option>
                    </select>
                    <input type="number" id="discountValue" value="0" min="0" step="0.01">
                </div>

                <div class="summary-row">
                    <label>Total Discount:</label>
                    <span class="value">{{ $currencySymbol }}<span id="discountText">0.00</span></span>
                </div>

                <div class="summary-input-group">
                    <label>VAT %:</label>
                    <input type="number" id="vatPercent" value="{{ $defaultVatPercent }}" min="0" step="0.01">
                </div>

                <div class="summary-row">
                    <label>VAT Amount:</label>
                    <span class="value">{{ $currencySymbol }}<span id="vatText">0.00</span></span>
                </div>

                <div class="summary-input-group">
                    <label>GST/ Tax Amount %:</label>
                    <input type="number" id="taxPercent" value="{{ $defaultTaxPercent }}" min="0" step="0.01">
                </div>

                <div class="summary-row grand-total">
                    <label>Grand Total:</label>
                    <span class="value">{{ $currencySymbol }}<span id="grandTotal">0.00</span></span>
                </div>

                <div id="posMessage"></div>
            </div>
        </div>

        {{-- Recent Orders Section --}}
        <div class="recent-orders-section">
            <div class="recent-orders-header">
                <span>Recent Orders</span>
                <a href="#" onclick="alert('See all orders - to be implemented'); return false;">See All</a>
            </div>

            <div class="order-filters">
                <button class="filter-btn active" data-filter="all" onclick="filterOrders('all')">ALL</button>
                <button class="filter-btn" data-filter="sale" onclick="filterOrders('sale')">Sales</button>
                <button class="filter-btn" data-filter="purchase" onclick="filterOrders('purchase')">Purchase</button>
                <button class="filter-btn" data-filter="return" onclick="filterOrders('return')">Return</button>
            </div>

            <div class="orders-list" id="ordersList">
                @php
                $currency = \App\Models\Setting::get('currency', 'USD');
                $currencySymbol = \App\Helpers\CurrencyHelper::getSymbol($currency);
                @endphp

                @if(isset($recentOrders) && count($recentOrders) > 0)
                @foreach($recentOrders as $order)
                <div class="order-item {{ $order['type'] }}" data-order-type="{{ $order['type'] }}">
                    <div class="order-item-header">
                        <div class="order-invoice">Invoice #{{ $order['invoice_no'] }}</div>
                        <div class="order-date">{{ $order['date']->format('M d, Y') }}</div>
                    </div>
                    <div class="order-amount">{{ $currencySymbol }}{{ number_format($order['amount'], 2) }}</div>
                    <div class="order-action">
                        @if($order['type'] === 'sale')
                        <a href="#" class="sale-now-link"
                            onclick="loadSaleIntoCart({{ $order['id'] }}); return false;">Sale Now</a>
                        <a href="{{ route('admin.pos.invoice.show', $order['id']) }}" target="_blank"
                            style="font-size: 11px; color: #666;">View</a>
                        @elseif($order['type'] === 'purchase')
                        <span style="font-size: 11px; color: #666;">Purchase</span>
                        <a href="{{ route('admin.purchase.show', $order['id']) }}" target="_blank"
                            style="font-size: 11px; color: #666;">View</a>
                        @else
                        <span style="font-size: 11px; color: #F44336;">{{ ucfirst($order['status']) }}</span>
                        <a href="{{ route('admin.pos.invoice.show', $order['id']) }}" target="_blank"
                            style="font-size: 11px; color: #666;">View</a>
                        @endif
                    </div>
                </div>
                @endforeach
                @else
                <div class="no-orders">No recent orders</div>
                @endif
            </div>
        </div>
    </div>

    {{-- Footer --}}
    <div class="pos-footer">
        <div class="footer-totals">
            <div class="footer-total-item">
                <span class="footer-total-label">Net Total</span>
                <span class="footer-total-value">{{ $currencySymbol }}<span id="netTotal">0.00</span></span>
            </div>
            <div class="footer-total-item">
                <span class="footer-total-label">Paid Amount</span>
                <input type="number" class="footer-input" id="paidAmount" value="0" min="0" step="0.01">
            </div>
            <div class="footer-total-item">
                <span class="footer-total-label">Due Amount</span>
                <input type="number" class="footer-input" id="dueAmount" value="0" min="0" step="0.01" readonly>
            </div>
        </div>
        <div class="payment-buttons">
            <button class="payment-btn btn-full-paid" id="btnFullPaid">FULL PAID</button>
            <button class="payment-btn btn-cash" id="btnCash">CASH PAYMENT</button>
            <button class="payment-btn btn-card" id="btnCard">CARD PAYMENT</button>
            <button class="payment-btn btn-mfs" id="btnMfs">MFS PAYMENT</button>
            <button class="payment-btn btn-due" id="btnDue">DUE PAYMENT</button>
        </div>
    </div>

    {{-- Keyboard Shortcut Button --}}
    <button class="keyboard-shortcut-btn" id="keyboardShortcutBtn" title="Keyboard Shortcuts">⌨️</button>

    {{-- Keyboard Shortcut Modal --}}
    <div class="keyboard-shortcut-modal" id="keyboardShortcutModal">
        <div class="keyboard-shortcut-content">
            <div class="keyboard-shortcut-header">
                <h3>⌨️ Keyboard Shortcuts</h3>
                <button class="keyboard-shortcut-close"
                    onclick="document.getElementById('keyboardShortcutModal').style.display='none'">×</button>
            </div>
            <div class="shortcut-list">
                <div class="shortcut-item">
                    <span class="shortcut-description">Focus Search</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">Ctrl</span>
                        <span class="shortcut-key plus">+</span>
                        <span class="shortcut-key">F</span>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span class="shortcut-description">Focus Paid Amount</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">Ctrl</span>
                        <span class="shortcut-key plus">+</span>
                        <span class="shortcut-key">P</span>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span class="shortcut-description">Full Paid Payment</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">F1</span>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span class="shortcut-description">Cash Payment</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">F2</span>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span class="shortcut-description">MFS Payment</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">F3</span>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span class="shortcut-description">Clear Cart</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">Ctrl</span>
                        <span class="shortcut-key plus">+</span>
                        <span class="shortcut-key">X</span>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span class="shortcut-description">Select Product 1-9</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">1</span>
                        <span class="shortcut-key plus">-</span>
                        <span class="shortcut-key">9</span>
                    </div>
                </div>
                <div class="shortcut-item">
                    <span class="shortcut-description">Show/Hide Shortcuts</span>
                    <div class="shortcut-keys">
                        <span class="shortcut-key">?</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Customer Modal --}}
    <div id="customerModal"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div
            style="background: white; padding: 25px; border-radius: 12px; max-width: 500px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
            <h3 style="margin-bottom: 20px; font-size: 20px; font-weight: 700; color: #212121;">Add New Customer</h3>
            <form id="customerForm">
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Name *</label>
                    <input type="text" id="customerName" required
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Phone</label>
                    <input type="text" id="customerPhone"
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Email</label>
                    <input type="email" id="customerEmail"
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;">
                </div>
                <div style="margin-bottom: 15px;">
                    <label style="display: block; margin-bottom: 5px; font-weight: 600; color: #555;">Address</label>
                    <textarea id="customerAddress" rows="3"
                        style="width: 100%; padding: 10px; border: 2px solid #E0E0E0; border-radius: 6px; font-size: 14px;"></textarea>
                </div>
                <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
                    <button type="button" onclick="document.getElementById('customerModal').style.display='none'"
                        style="padding: 10px 20px; border: 2px solid #ddd; background: white; border-radius: 6px; cursor: pointer; font-weight: 600;">Cancel</button>
                    <button type="submit"
                        style="padding: 10px 20px; background: linear-gradient(135deg, #2196F3 0%, #1976D2 100%); color: white; border: none; border-radius: 6px; cursor: pointer; font-weight: 600;">Add
                        Customer</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Batch Selection Modal (hidden, will be shown via JS) --}}
    <div id="batchModal"
        style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.6); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(4px);">
        <div
            style="background: white; padding: 25px; border-radius: 12px; max-width: 450px; width: 90%; box-shadow: 0 10px 40px rgba(0,0,0,0.3);">
            <h3 style="margin-bottom: 20px; font-size: 20px; font-weight: 700; color: #212121;">Select Batch</h3>
            <div id="batchOptions" style="max-height: 400px; overflow-y: auto;"></div>
            <div style="margin-top: 20px; display: flex; gap: 10px; justify-content: flex-end;">
                <button onclick="document.getElementById('batchModal').style.display='none'"
                    style="padding: 10px 20px; border: 2px solid #ddd; background: white; border-radius: 6px; cursor: pointer; font-weight: 600; transition: all 0.2s ease;"
                    onmouseover="this.style.borderColor='#999'; this.style.background='#f5f5f5'"
                    onmouseout="this.style.borderColor='#ddd'; this.style.background='white'">Cancel</button>
            </div>
        </div>
    </div>

    <script>
        const productData = @json($productData ?? []);

        // Initialize cart from localStorage or empty object
        let cart = {};
        const currentStoreId = @json(session('current_store_id'));
        const CART_STORAGE_KEY = `pos_cart_${currentStoreId || 'main'}`;

        function sanitizeCart() {
            let removed = 0;
            Object.keys(cart).forEach(key => {
                const item = cart[key];
                const product = productData[item.product_id];
                if (!product || !Array.isArray(product.batches)) {
                    delete cart[key];
                    removed++;
                    return;
                }
                const batch = product.batches.find(b => b.id === item.batch_id);
                if (!batch) {
                    delete cart[key];
                    removed++;
                }
            });
            if (removed > 0) {
                saveCartToStorage();
            }
        }
        
        // Load cart from localStorage on page load
        function loadCartFromStorage() {
            try {
                const savedCart = localStorage.getItem(CART_STORAGE_KEY);
                if (savedCart) {
                    cart = JSON.parse(savedCart);
                    sanitizeCart();
                    // Render cart after loading
                    if (typeof renderCart === 'function') {
                        renderCart();
                    }
                }
            } catch (e) {
                console.error('Error loading cart from localStorage:', e);
                cart = {};
            }
        }
        
        // Save cart to localStorage
        function saveCartToStorage() {
            try {
                localStorage.setItem(CART_STORAGE_KEY, JSON.stringify(cart));
            } catch (e) {
                console.error('Error saving cart to localStorage:', e);
            }
        }
        
        // Load cart on page load
        loadCartFromStorage();
        
        const csrfToken = document.querySelector('meta[name="csrf-token"]').content;
        @php
        $currency = \App\Models\Setting:: get('currency', 'USD');
        $currencySymbol = \App\Helpers\CurrencyHelper:: getSymbol($currency);
        @endphp
        const currencySymbol = @json($currencySymbol);
        // Debug: Log productData to console (only in development)

        // Verify productData structure
        try {
            Object.keys(productData).forEach(id => {
                const p = productData[id];
                if (!p.batches || !Array.isArray(p.batches)) {
                    console.error('Invalid product data for ID:', id, p);
                }
            });
        } catch (e) {
            console.error('ERROR: Product data structure is invalid!', e);
            console.error('This usually means there are syntax errors in the Blade template.');
        }

        // Product search
        const productSearchInput = document.getElementById('productSearch');
        productSearchInput.addEventListener('input', function (e) {
            const searchText = e.target.value.toLowerCase();
            let visibleCount = 0;
            document.querySelectorAll('.product-card').forEach(card => {
                const searchableText = card.getAttribute('data-search-text');
                if (searchableText.includes(searchText)) {
                    card.style.display = '';
                    visibleCount++;
                } else {
                    card.style.display = 'none';
                }
            });
        });

        // Allow Enter key in search to add first visible product
        productSearchInput.addEventListener('keydown', function (e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                const visibleCards = Array.from(document.querySelectorAll('.product-card')).filter(card => card.style.display !== 'none');
                if (visibleCards.length > 0) {
                    visibleCards[0].click();
                    this.value = '';
                }
            }
        });

        function fetchBatchesForProduct(productId) {
            return fetch(`/api/pos/product/${productId}/batches`)
                .then(r => r.ok ? r.json() : Promise.reject(new Error('Failed to load batches')))
                .then(batches => {
                    if (!productData[productId]) {
                        return null;
                    }
                    productData[productId].batches = (Array.isArray(batches) ? batches : []).map(batch => ({
                        id: batch.id,
                        batch_no: batch.batch_no,
                        expiry_date: batch.expiry_date,
                        stock: batch.stock,
                        expiryColor: batch.expiryColor || '#15803d',
                    }));
                    return productData[productId];
                });
        }

        function ensureProductBatches(productId) {
            const product = productData[productId];
            if (!product) {
                return Promise.resolve(null);
            }
            if (!product.batches || product.batches.length === 0) {
                return fetchBatchesForProduct(productId);
            }
            return Promise.resolve(product);
        }

        // Product card click - Wait for DOM to be ready
        function initializeProductCards() {
            const productCards = document.querySelectorAll('.product-card');

            if (productCards.length === 0) {
                console.warn('No product cards found!');
                return;
            }

            productCards.forEach((card, index) => {
                if (card.dataset.posClickBound === '1') {
                    return;
                }
                card.dataset.posClickBound = '1';
                const productId = parseInt(card.getAttribute('data-product-id'));

                card.addEventListener('click', function (e) {
                    e.preventDefault();
                    e.stopPropagation();
                    const clickedProductId = parseInt(this.getAttribute('data-product-id'));

                    ensureProductBatches(clickedProductId).then(product => {
                        if (!product) {
                            console.error('Product data not found for ID:', clickedProductId);
                            console.error('Available IDs:', Object.keys(productData));
                            showMessage('error', 'Product data not loaded. Please refresh the page.');
                            return;
                        }

                        if (!product.batches || product.batches.length === 0) {
                            showMessage('error', 'No batches available for this product');
                            return;
                        }

                        if (product.batches.length === 1) {
                            // Only one batch, add directly
                            addToCart(clickedProductId, product.batches[0].id);
                        } else {
                            // Multiple batches, show modal
                            showBatchModal(clickedProductId);
                        }
                    }).catch(err => {
                        console.error('Batch load error:', err);
                        showMessage('error', 'Failed to load batches. Please refresh the page.');
                    });
                });

                // Make card visually clickable
                card.style.cursor = 'pointer';
            });
        }

        // Initialize when DOM is ready - use multiple methods to ensure it runs
        function initAll() {
            initializeProductCards();
            updateTotals();
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initAll);
        } else {
            // DOM already loaded, but wait a bit for everything to render
            setTimeout(initAll, 100);
        }

        function showBatchModal(productId) {
            const product = productData[productId];

            if (!product || !product.batches || product.batches.length === 0) {
                showMessage('error', 'No batches available for this product');
                return;
            }

            const modal = document.getElementById('batchModal');
            const optionsDiv = document.getElementById('batchOptions');

            optionsDiv.innerHTML = product.batches.map(batch => `
                <div style="padding: 12px; border: 2px solid ${batch.expiryColor}; margin-bottom: 10px; border-radius: 6px; cursor: pointer; background: ${batch.expiryColor}15; transition: all 0.2s ease;"
                     onmouseover="this.style.background='${batch.expiryColor}25'; this.style.transform='translateX(5px)'"
                     onmouseout="this.style.background='${batch.expiryColor}15'; this.style.transform='translateX(0)'"
                     onclick="addToCart(${productId}, ${batch.id}); document.getElementById('batchModal').style.display='none';">
                    <strong style="color: ${batch.expiryColor};">${batch.batch_no}</strong> | Exp: ${batch.expiry_date} | Stock: ${batch.stock}
                </div>
            `).join('');

            modal.style.display = 'flex';
        }

        // Sound effect for cart
        function playCartSound() {
            try {
                // Try to create audio context (may require user interaction first)
                const AudioContextClass = window.AudioContext || window.webkitAudioContext;
                if (!AudioContextClass) {
                    return;
                }

                const audioContext = new AudioContextClass();
                const oscillator = audioContext.createOscillator();
                const gainNode = audioContext.createGain();

                oscillator.connect(gainNode);
                gainNode.connect(audioContext.destination);

                oscillator.frequency.value = 800;
                oscillator.type = 'sine';

                gainNode.gain.setValueAtTime(0.3, audioContext.currentTime);
                gainNode.gain.exponentialRampToValueAtTime(0.01, audioContext.currentTime + 0.1);

                oscillator.start(audioContext.currentTime);
                oscillator.stop(audioContext.currentTime + 0.1);

            } catch (e) {
                // AudioContext may require user interaction - this is normal
            }
        }

        function addToCart(productId, batchId) {
            const product = productData[productId];

            if (!product) {
                console.error('Product not found:', productId);
                console.error('Available products:', Object.keys(productData));
                showMessage('error', 'Product not found');
                return;
            }

            const batch = product.batches.find(b => b.id === batchId);

            if (!batch || batch.stock <= 0) {
                showMessage('error', 'Batch not available or out of stock');
                return;
            }

            const key = `${productId}-${batchId}`;

            if (!cart[key]) {
                cart[key] = {
                    product_id: productId,
                    batch_id: batchId,
                    name: product.name,
                    price: product.price,
                    batch_no: batch.batch_no,
                    expiry_date: batch.expiry_date,
                    qty: 1,
                    discount: 0
                };
                showMessage('success', `${product.name} added to cart`);
            } else {
                if (cart[key].qty >= batch.stock) {
                    showMessage('error', `Insufficient stock. Available: ${batch.stock}`);
                    return;
                }
                cart[key].qty++;
                showMessage('success', `${product.name} quantity increased`);
            }

            // Play sound when item added to cart
            playCartSound();
            renderCart();
            saveCartToStorage(); // Save to localStorage
        }

        function removeFromCart(key) {
            const item = cart[key];
            if (item) {
                delete cart[key];
                renderCart();
                saveCartToStorage(); // Save to localStorage
                showMessage('success', `${item.name} removed from cart`);
            }
        }

        function updateQty(key, newQty) {
            const item = cart[key];
            if (!item) return;

            const product = productData[item.product_id];
            const batch = product.batches.find(b => b.id === item.batch_id);

            if (!batch) {
                showMessage('error', 'Batch not found');
                removeFromCart(key);
                return;
            }

            newQty = parseInt(newQty) || 0;

            if (newQty <= 0) {
                removeFromCart(key);
                return;
            }

            if (newQty > batch.stock) {
                showMessage('error', `Insufficient stock. Available: ${batch.stock}`);
                newQty = batch.stock;
            }

            cart[key].qty = newQty;
            renderCart();
            saveCartToStorage(); // Save to localStorage
        }

        function updateItemDiscount(key, discount) {
            if (cart[key]) {
                const discountValue = parseFloat(discount) || 0;
                cart[key].discount = Math.min(Math.max(discountValue, 0), 100); // Clamp between 0 and 100
                renderCart();
                saveCartToStorage(); // Save to localStorage
            }
        }

        function renderCart() {
            const cartBody = document.getElementById('cartBody');

            if (Object.keys(cart).length === 0) {
                cartBody.innerHTML = '<tr><td colspan="6" class="empty-cart">No items in cart</td></tr>';
                updateTotals();
                return;
            }

            let html = '';
            let subtotal = 0;

            Object.entries(cart).forEach(([key, item]) => {
                const itemSubtotal = item.qty * item.price;
                const itemDiscountAmount = itemSubtotal * (item.discount / 100);
                const itemTotal = itemSubtotal - itemDiscountAmount;
                subtotal += itemTotal;

                const batchInfo = productData[item.product_id].batches.find(b => b.id === item.batch_id);
                const expiryColor = batchInfo ? batchInfo.expiryColor : '#666';

                html += `
                    <tr>
                        <td><strong>${item.name}</strong></td>
                        <td>
                            <input type="number" class="qty-input" value="${item.qty}" min="1" max="${batchInfo ? batchInfo.stock : 999}"
                                   onchange="updateQty('${key}', this.value)" onblur="if(this.value <= 0) this.value = 1; updateQty('${key}', this.value)">
                        </td>
                        <td>${currencySymbol}${item.price.toFixed(2)}</td>
                        <td>
                            <input type="number" class="discount-input" value="${item.discount.toFixed(1)}" min="0" max="100" step="0.1"
                                   onchange="updateItemDiscount('${key}', this.value)" onblur="if(this.value < 0) this.value = 0; if(this.value > 100) this.value = 100; updateItemDiscount('${key}', this.value)" placeholder="0">
                        </td>
                        <td><strong>${currencySymbol}${itemTotal.toFixed(2)}</strong></td>
                        <td>
                            <button class="btn-remove" onclick="removeFromCart('${key}')" title="Remove item">✕</button>
                        </td>
                    </tr>
                `;
            });

            cartBody.innerHTML = html;
            updateTotals();
        }

        function updateTotals() {
            let subtotal = 0;
            let totalItemDiscounts = 0;

            Object.values(cart).forEach(item => {
                const itemSubtotal = item.qty * item.price;
                const itemDiscount = itemSubtotal * (item.discount / 100);
                totalItemDiscounts += itemDiscount;
                subtotal += itemSubtotal - itemDiscount;
            });

            // Sale-level discount
            const discountValue = parseFloat(document.getElementById('discountValue').value) || 0;
            const discountType = document.getElementById('discountType').value;
            const saleDiscount = discountType === 'percent'
                ? subtotal * (discountValue / 100)
                : discountValue;

            const afterDiscount = Math.max(subtotal - saleDiscount, 0);

            // VAT
            const vatPercent = parseFloat(document.getElementById('vatPercent').value) || 0;
            const vatAmount = afterDiscount * (vatPercent / 100);

            // Tax/GST
            const taxPercent = parseFloat(document.getElementById('taxPercent').value) || 0;
            const taxAmount = afterDiscount * (taxPercent / 100);

            const grandTotal = afterDiscount + vatAmount + taxAmount;
            const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
            const dueAmount = Math.max(grandTotal - paidAmount, 0);

            // Update due amount field
            document.getElementById('dueAmount').value = dueAmount.toFixed(2);

            // Update displays - currency symbol is handled in HTML
            document.getElementById('subtotalText').textContent = subtotal.toFixed(2);
            document.getElementById('discountText').textContent = (totalItemDiscounts + saleDiscount).toFixed(2);
            document.getElementById('vatText').textContent = vatAmount.toFixed(2);
            document.getElementById('taxPercent').value = taxPercent;
            document.getElementById('grandTotal').textContent = grandTotal.toFixed(2);
            document.getElementById('netTotal').textContent = grandTotal.toFixed(2);
            document.getElementById('dueAmount').value = dueAmount.toFixed(2);

            // Enable/disable payment buttons
            const hasItems = Object.keys(cart).length > 0;
            const customerId = document.getElementById('customerSelect').value;
            const hasCustomer = customerId && customerId !== '';

            document.getElementById('btnFullPaid').disabled = !hasItems || grandTotal <= 0;
            document.getElementById('btnCash').disabled = !hasItems || grandTotal <= 0;
            document.getElementById('btnMfs').disabled = !hasItems || grandTotal <= 0;
            document.getElementById('btnDue').disabled = !hasItems || grandTotal <= 0 || !hasCustomer;
        }

        function showMessage(type, text) {
            const msgBox = document.getElementById('posMessage');
            msgBox.style.display = 'block';
            msgBox.textContent = text;

            const classMap = {
                'error': 'message-error',
                'success': 'message-success',
                'info': 'message-info'
            };
            msgBox.className = classMap[type] || 'message-success';

            setTimeout(() => {
                msgBox.style.display = 'none';
            }, 3000);
        }

        // Event listeners for discount, VAT, tax and paid amount
        document.getElementById('discountValue').addEventListener('input', updateTotals);
        document.getElementById('discountType').addEventListener('change', updateTotals);
        document.getElementById('vatPercent').addEventListener('input', updateTotals);
        document.getElementById('taxPercent').addEventListener('input', updateTotals);
        document.getElementById('paidAmount').addEventListener('input', updateTotals);

        // Payment buttons
        document.getElementById('btnFullPaid').addEventListener('click', () => {
            const grandTotal = parseFloat(document.getElementById('grandTotal').textContent) || 0;
            document.getElementById('paidAmount').value = grandTotal.toFixed(2);
            updateTotals();
            checkout('cash');
        });
        document.getElementById('btnCash').addEventListener('click', () => checkout('cash'));
        document.getElementById('btnCard').addEventListener('click', () => checkout('card'));
        document.getElementById('btnMfs').addEventListener('click', () => checkout('mfs'));
        document.getElementById('btnDue').addEventListener('click', () => checkout('due'));

        function checkout(paymentMethod) {
            const items = Object.values(cart).map(i => ({
                id: i.product_id,
                batch_id: i.batch_id,
                qty: i.qty
            }));

            if (!items.length) {
                showMessage('error', 'Cart is empty');
                return;
            }

            // Validate customer for due payment
            if (paymentMethod === 'due') {
                const customerId = document.getElementById('customerSelect').value;
                if (!customerId || customerId === '' || customerId === '0') {
                    showMessage('error', 'Please select a customer for due payment');
                    // Re-enable buttons
                    document.querySelectorAll('.payment-btn').forEach(btn => btn.disabled = false);
                    return;
                }

                // Validate paid amount doesn't exceed grand total
                const grandTotal = parseFloat(document.getElementById('grandTotal').textContent) || 0;
                const paidAmount = parseFloat(document.getElementById('paidAmount').value) || 0;
                const dueAmount = grandTotal - paidAmount;

                if (dueAmount <= 0) {
                    showMessage('error', 'Due amount must be greater than zero. Use full payment instead.');
                    document.querySelectorAll('.payment-btn').forEach(btn => btn.disabled = false);
                    return;
                }

                if (paidAmount > grandTotal) {
                    showMessage('error', 'Paid amount cannot exceed grand total');
                    document.querySelectorAll('.payment-btn').forEach(btn => btn.disabled = false);
                    return;
                }
            }

            // Calculate original subtotal (without any discounts) - this is what API will calculate
            const originalSubtotal = Object.values(cart).reduce((sum, item) => {
                return sum + (item.qty * item.price);
            }, 0);

            // Calculate total item discounts amount
            const totalItemDiscountAmount = Object.values(cart).reduce((sum, item) => {
                const itemSubtotal = item.qty * item.price;
                return sum + (itemSubtotal * (item.discount / 100));
            }, 0);

            // After item discounts
            const subtotalAfterItemDiscounts = originalSubtotal - totalItemDiscountAmount;

            // Sale-level discount (applied on subtotal after item discounts)
            const discountValue = parseFloat(document.getElementById('discountValue').value) || 0;
            const discountType = document.getElementById('discountType').value;
            const saleDiscountAmount = discountType === 'percent'
                ? subtotalAfterItemDiscounts * (discountValue / 100)
                : discountValue;

            // Total discount (item discounts + sale discount)
            const totalDiscountAmount = totalItemDiscountAmount + saleDiscountAmount;

            const vatPercent = parseFloat(document.getElementById('vatPercent').value) || 0;
            const taxPercent = parseFloat(document.getElementById('taxPercent').value) || 0;

            // Disable buttons
            document.querySelectorAll('.payment-btn').forEach(btn => btn.disabled = true);

            // Calculate API discount values: aggregate all discounts (item + sale) as percentage
            let apiDiscountValue = 0;
            let apiDiscountType = null;

            if (totalDiscountAmount > 0 && originalSubtotal > 0) {
                // Convert total discount to percentage of original subtotal
                apiDiscountType = 'percent';
                apiDiscountValue = (totalDiscountAmount / originalSubtotal) * 100;
            } else if (discountValue > 0) {
                // Fallback to sale-level discount if no item discounts
                apiDiscountType = discountType || null;
                apiDiscountValue = discountValue;
            }

            // Prepare request data
            const requestData = {
                items,
                customer_id: document.getElementById('customerSelect').value || null,
                discount_value: apiDiscountValue,
                discount_type: apiDiscountType,
                vat_percent: vatPercent,
                tax_percent: taxPercent,
                payment_method: paymentMethod
            };

            // Add due payment specific fields
            if (paymentMethod === 'due') {
                const paidAmt = parseFloat(document.getElementById('paidAmount').value) || 0;
                const grandTotal = parseFloat(document.getElementById('grandTotal').textContent) || 0;
                const dueAmt = Math.max(grandTotal - paidAmt, 0);

                requestData.paid_amount = paidAmt;
                // Don't send due_amount - backend calculates it
            }

            fetch('/api/pos/sale', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(requestData)
            })
                .then(r => {
                    if (!r.ok) {
                        return r.json().then(err => {
                            console.error('API Error:', err);
                            return Promise.reject(err);
                        });
                    }
                    return r.json();
                })
                .then(data => {
                    if (!data.success) {
                        showMessage('error', data.message || 'Sale failed');
                        // Re-enable buttons on error
                        document.querySelectorAll('.payment-btn').forEach(btn => btn.disabled = false);
                        return;
                    }

                    if (!data.sale_id) {
                        showMessage('error', 'Sale completed but invoice ID is missing');
                        document.querySelectorAll('.payment-btn').forEach(btn => btn.disabled = false);
                        return;
                    }

                    showMessage('success', `Sale completed successfully! Invoice: ${data.invoice_no || data.sale_id}`);

                    // Open invoice in new tab
                    setTimeout(() => {
                        window.open('/admin/pos/invoice/' + data.sale_id, '_blank');
                    }, 500);

                    // Clear cart and reset form
                    Object.keys(cart).forEach(k => delete cart[k]);
                    saveCartToStorage(); // Clear from localStorage
                    document.getElementById('paidAmount').value = 0;
                    document.getElementById('discountValue').value = 0;
                    document.getElementById('discountType').value = 'fixed';
                    document.getElementById('vatPercent').value = 0;
                    document.getElementById('taxPercent').value = 0;
                    renderCart();
                })
                .catch(err => {
                    console.error('Checkout error:', err);
                    const errorMsg = err.message || err.error || 'Sale failed. Please try again.';
                    showMessage('error', errorMsg);
                    // Re-enable buttons on error
                    document.querySelectorAll('.payment-btn').forEach(btn => btn.disabled = false);
                })
                .finally(() => {
                    updateTotals();
                });
        }

        // Load customers into select (remove duplicates by name+phone)
        const customers = @json($customers ?? []);
        const customerSelect = document.getElementById('customerSelect');
        const seenCustomers = new Map(); // Track seen name+phone combinations with customer ID
        
        // First, clear existing options except "Walking Customer"
        const walkingCustomerOption = customerSelect.querySelector('option[value=""]');
        customerSelect.innerHTML = '';
        if (walkingCustomerOption) {
            customerSelect.appendChild(walkingCustomerOption);
        }
        
        customers.forEach(customer => {
            if (!customer || !customer.name) return; // Skip invalid customers
            
            // Create unique key from name and phone (normalized)
            const name = (customer.name || '').toLowerCase().trim();
            const phone = (customer.phone || '').trim();
            const key = name + '|' + phone;
            
            // Only add if not already seen, or if this is a different ID (keep first one)
            if (!seenCustomers.has(key)) {
                seenCustomers.set(key, customer.id);
                const option = document.createElement('option');
                option.value = customer.id;
                option.textContent = customer.name + (customer.phone ? ' - ' + customer.phone : '');
                customerSelect.appendChild(option);
            }
        });

        // Load vendors into select
        const vendors = @json($vendors ?? []);
        const vendorSelect = document.getElementById('vendorSelect');
        vendors.forEach(vendor => {
            const option = document.createElement('option');
            option.value = vendor.id;
            option.textContent = vendor.name + (vendor.company_name ? ' - ' + vendor.company_name : '');
            vendorSelect.appendChild(option);
        });

        // Customer Management
        document.getElementById('btnAddCustomer').addEventListener('click', function () {
            document.getElementById('customerModal').style.display = 'flex';
        });

        let isSubmitting = false; // Prevent duplicate submissions
        document.getElementById('customerForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            
            if (isSubmitting) {
                return; // Prevent duplicate submissions
            }
            
            isSubmitting = true;
            
            const formData = {
                name: document.getElementById('customerName').value,
                phone: document.getElementById('customerPhone').value,
                email: document.getElementById('customerEmail').value,
                address: document.getElementById('customerAddress').value,
            };

            try {
                const response = await fetch('{{ route("admin.pos.customers.store") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(formData)
                });

                const data = await response.json();
                if (data.success) {
                    // Check if customer already exists in dropdown
                    const existingOption = Array.from(customerSelect.options).find(
                        opt => opt.value == data.customer.id
                    );
                    
                    if (!existingOption) {
                        // Add to select only if not already present
                        const option = document.createElement('option');
                        option.value = data.customer.id;
                        option.textContent = data.customer.name + (data.customer.phone ? ' - ' + data.customer.phone : '');
                        customerSelect.appendChild(option);
                    }
                    
                    customerSelect.value = data.customer.id;

                    // Close modal and reset form
                    document.getElementById('customerModal').style.display = 'none';
                    document.getElementById('customerForm').reset();
                    
                    if (data.existing) {
                        showMessage('info', 'Customer already exists. Selected existing customer.');
                    } else {
                        showMessage('success', 'Customer added successfully');
                    }
                } else {
                    showMessage('error', data.message || 'Failed to add customer');
                }
            } catch (error) {
                showMessage('error', 'Error adding customer: ' + error.message);
            } finally {
                isSubmitting = false; // Reset flag
            }
        });

        // Keyboard Shortcuts
        document.addEventListener('keydown', function (e) {
            // Show/hide shortcuts modal
            if (e.key === '?') {
                e.preventDefault();
                const modal = document.getElementById('keyboardShortcutModal');
                modal.style.display = modal.style.display === 'flex' ? 'none' : 'flex';
                return;
            }

            // Number keys 1-9 to select products (when not in input)
            const isInput = e.target.tagName === 'INPUT' || e.target.tagName === 'SELECT' || e.target.tagName === 'TEXTAREA';
            if (!isInput && e.key >= '1' && e.key <= '9') {
                const visibleCards = Array.from(document.querySelectorAll('.product-card'))
                    .filter(card => card.style.display !== 'none');
                const index = parseInt(e.key) - 1;
                if (visibleCards[index]) {
                    visibleCards[index].click();
                }
                return;
            }

            // Ignore shortcuts when typing in inputs (but allow Escape and shortcuts with modifiers)
            if (isInput && !e.ctrlKey && !e.metaKey && e.key !== 'Escape' && e.key !== 'F1' && e.key !== 'F2' && e.key !== 'F3' && e.key !== '?') {
                if (e.key === 'Escape') {
                    e.target.blur();
                }
                return;
            }

            // Ctrl+F - Focus search
            if (e.ctrlKey && e.key === 'f') {
                e.preventDefault();
                document.getElementById('productSearch').focus();
                return;
            }

            // Ctrl+P - Focus paid amount
            if (e.ctrlKey && e.key === 'p') {
                e.preventDefault();
                document.getElementById('paidAmount').focus();
                document.getElementById('paidAmount').select();
                return;
            }

            // Ctrl+X - Clear cart
            if (e.ctrlKey && e.key === 'x') {
                e.preventDefault();
                if (confirm('Clear all items from cart?')) {
                    Object.keys(cart).forEach(k => delete cart[k]);
                    saveCartToStorage(); // Clear from localStorage
                    renderCart();
                    showMessage('success', 'Cart cleared');
                }
                return;
            }

            // F1 - Full Paid
            if (e.key === 'F1') {
                e.preventDefault();
                const btn = document.getElementById('btnFullPaid');
                if (!btn.disabled) {
                    btn.click();
                }
                return;
            }

            // F2 - Cash Payment
            if (e.key === 'F2') {
                e.preventDefault();
                const btn = document.getElementById('btnCash');
                if (!btn.disabled) {
                    btn.click();
                }
                return;
            }

            // F3 - MFS Payment
            if (e.key === 'F3') {
                e.preventDefault();
                const btn = document.getElementById('btnMfs');
                if (!btn.disabled) {
                    btn.click();
                }
                return;
            }
        });

        // Keyboard shortcut button click (both header and floating)
        function showKeyboardShortcuts() {
            const modal = document.getElementById('keyboardShortcutModal');
            modal.style.display = 'flex';
        }

        const headerKeyboardBtn = document.getElementById('keyboardShortcutBtnHeader');
        const floatingKeyboardBtn = document.getElementById('keyboardShortcutBtn');

        if (headerKeyboardBtn) {
            headerKeyboardBtn.addEventListener('click', showKeyboardShortcuts);
        }
        if (floatingKeyboardBtn) {
            floatingKeyboardBtn.addEventListener('click', showKeyboardShortcuts);
        }

        // Close modal when clicking outside
        document.getElementById('keyboardShortcutModal').addEventListener('click', function (e) {
            if (e.target === this) {
                this.style.display = 'none';
            }
        });

        // Close modal with Escape key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                document.getElementById('keyboardShortcutModal').style.display = 'none';
                document.getElementById('batchModal').style.display = 'none';
            }
        });

        // Verify all critical functions exist
        function verifyFunctions() {
            const required = ['addToCart', 'renderCart', 'updateTotals', 'showMessage', 'removeFromCart', 'updateQty', 'updateItemDiscount', 'checkout'];
            const missing = required.filter(fn => typeof window[fn] === 'undefined');
            if (missing.length > 0) {
                console.error('Missing functions:', missing);
                return false;
            }
            return true;
        }

        // Initialize everything
        function initializePOS() {

            // Verify functions
            if (!verifyFunctions()) {
                console.error('POS initialization failed - missing functions');
                return;
            }

            // Verify productData
            if (Object.keys(productData).length === 0) {
                console.warn('No products loaded in productData');
            } else {
            }

            // Initialize product cards
            initializeProductCards();

            // Initialize totals
            updateTotals();

            // Verify cart is initialized
            if (typeof cart === 'undefined') {
                console.error('Cart object not defined!');
            } else {
            }

        }

        // Run initialization when DOM is ready
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializePOS);
        } else {
            // DOM already loaded
            setTimeout(initializePOS, 100);
        }

        // Also try immediate initialization as fallback
        if (document.body) {
            setTimeout(initializePOS, 500);
        }

        // Order filtering
        function filterOrders(type) {
            const orders = document.querySelectorAll('.order-item');
            const filterBtns = document.querySelectorAll('.filter-btn');

            // Update button states
            filterBtns.forEach(btn => {
                btn.classList.remove('active', 'sales-active');
                if (btn.dataset.filter === type) {
                    if (type === 'sale') {
                        btn.classList.add('sales-active');
                    } else {
                        btn.classList.add('active');
                    }
                }
            });

            // Filter orders
            orders.forEach(order => {
                if (type === 'all') {
                    order.style.display = '';
                } else {
                    if (order.dataset.orderType === type) {
                        order.style.display = '';
                    } else {
                        order.style.display = 'none';
                    }
                }
            });
        }

        // Load sale into cart (Sale Now functionality)
        async function loadSaleIntoCart(saleId) {
            try {
                showMessage('info', 'Loading sale items...');

                const response = await fetch(`/api/pos/sale/${saleId}/items`, {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    }
                });

                if (!response.ok) {
                    throw new Error('Failed to load sale');
                }

                const data = await response.json();

                if (data.success && data.items) {
                    // Clear current cart
                    Object.keys(cart).forEach(k => delete cart[k]);
                    saveCartToStorage(); // Clear from localStorage before loading new items

                    // Add items from sale to cart
                    for (const item of data.items) {
                        const product = productData[item.product_id];
                        if (!product) continue;

                        const batch = product.batches.find(b => b.id === item.batch_id);
                        if (!batch) continue;

                        const key = `${item.product_id}-${item.batch_id}`;
                        cart[key] = {
                            product_id: item.product_id,
                            batch_id: item.batch_id,
                            name: product.name,
                            price: product.price,
                            batch_no: batch.batch_no,
                            expiry_date: batch.expiry_date,
                            qty: item.quantity,
                            discount: 0
                        };
                    }

                    renderCart();
                    saveCartToStorage(); // Save loaded items to localStorage
                    showMessage('success', 'Sale items loaded into cart');
                } else {
                    showMessage('error', 'No items found in this sale');
                }
            } catch (error) {
                console.error('Error loading sale:', error);
                showMessage('error', 'Failed to load sale: ' + error.message);
            }
        }

        // Ensure addToCart is globally accessible
        window.addToCart = addToCart;
        window.playCartSound = playCartSound;
        window.loadSaleIntoCart = loadSaleIntoCart;
        window.filterOrders = filterOrders;
    </script>
</body>

</html>

