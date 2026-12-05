<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111827">

    <title>403 | غير مسموح بالوصول</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            overflow-x: hidden;
            background: #101827;
            color: #e5e7eb;
            font-family: "Cairo", Tahoma, Arial, sans-serif;
        }

        /* Background */
        .background-glow {
            position: fixed;
            width: 550px;
            height: 550px;
            border-radius: 50%;
            background: rgba(37, 99, 235, .09);
            filter: blur(100px);
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            pointer-events: none;
        }

        .error-card {
            position: relative;
            width: 100%;
            max-width: 490px;
            padding: 48px 38px 40px;
            text-align: center;
            background: linear-gradient(145deg, #202c3d, #182333);
            border: 1px solid rgba(148, 163, 184, .13);
            border-radius: 24px;
            box-shadow:
                0 30px 80px rgba(0, 0, 0, .35),
                inset 0 1px 0 rgba(255, 255, 255, .035);
            overflow: hidden;
            animation: appear .65s ease both;
        }

        .error-card::before {
            content: "";
            position: absolute;
            top: 0;
            right: 12%;
            width: 76%;
            height: 2px;
            background: linear-gradient(
                90deg,
                transparent,
                #3b82f6,
                #60a5fa,
                transparent
            );
        }

        /* Icon */
        .icon-wrapper {
            width: 92px;
            height: 92px;
            margin: 0 auto 26px;
            display: flex;
            align-items: center;
            justify-content: center;
            position: relative;
            border-radius: 27px;
            background: rgba(248, 113, 113, .07);
            border: 1px solid rgba(248, 113, 113, .17);
            box-shadow: 0 10px 35px rgba(239, 68, 68, .06);
        }

        .icon-wrapper::before {
            content: "";
            position: absolute;
            inset: 7px;
            border: 1px solid rgba(248, 113, 113, .10);
            border-radius: 21px;
        }

        .icon-wrapper svg {
            width: 42px;
            height: 42px;
            stroke: #f87171;
            stroke-width: 1.6;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        /* Error number */
        .error-code {
            font-size: 88px;
            font-weight: 900;
            line-height: 1;
            letter-spacing: 5px;
            margin-bottom: 18px;
            background: linear-gradient(180deg, #93c5fd 5%, #3b82f6 95%);
            -webkit-background-clip: text;
            background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        .status-badge {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            padding: 6px 13px;
            margin-bottom: 17px;
            border-radius: 30px;
            background: rgba(248, 113, 113, .08);
            border: 1px solid rgba(248, 113, 113, .13);
            color: #fca5a5;
            font-size: 11px;
            font-weight: 700;
        }

        .status-dot {
            width: 6px;
            height: 6px;
            background: #f87171;
            border-radius: 50%;
            box-shadow: 0 0 9px rgba(248, 113, 113, .6);
        }

        h1 {
            color: #f9fafb;
            font-size: 23px;
            font-weight: 800;
            margin-bottom: 12px;
        }

        .description {
            max-width: 340px;
            margin: 0 auto;
            color: #9ca3af;
            font-size: 14px;
            line-height: 2.1;
        }

        /* Divider */
        .divider {
            display: flex;
            align-items: center;
            gap: 12px;
            margin: 29px 0 25px;
        }

        .divider span {
            height: 1px;
            flex: 1;
            background: rgba(148, 163, 184, .12);
        }

        .divider i {
            width: 5px;
            height: 5px;
            border-radius: 50%;
            background: #475569;
        }

        /* Button */
        .back-btn {
            min-height: 48px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            padding: 12px 27px;
            border: 1px solid rgba(96, 165, 250, .25);
            border-radius: 12px;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
            font-size: 14px;
            font-weight: 700;
            text-decoration: none;
            transition: all .25s ease;
            box-shadow: 0 7px 20px rgba(37, 99, 235, .16);
        }

        .back-btn:hover {
            background: linear-gradient(135deg, #3b82f6, #2563eb);
            box-shadow: 0 10px 28px rgba(37, 99, 235, .25);
            transform: translateY(-3px);
        }

        .back-btn:active {
            transform: translateY(-1px);
        }

        .back-btn svg {
            width: 18px;
            height: 18px;
            stroke: currentColor;
            stroke-width: 2;
            fill: none;
            stroke-linecap: round;
            stroke-linejoin: round;
            transition: transform .25s ease;
        }

        .back-btn:hover svg {
            transform: translateX(3px);
        }

        .footer-note {
            margin-top: 25px;
            color: #64748b;
            font-size: 11px;
        }

        /* Animation */
        @keyframes appear {
            from {
                opacity: 0;
                transform: translateY(18px) scale(.98);
            }

            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        @media (max-width: 480px) {
            .error-card {
                padding: 38px 23px 32px;
                border-radius: 20px;
            }

            .error-code {
                font-size: 72px;
            }

            .icon-wrapper {
                width: 82px;
                height: 82px;
            }

            h1 {
                font-size: 20px;
            }

            .description {
                font-size: 13px;
            }
        }

        @media (prefers-reduced-motion: reduce) {
            .error-card {
                animation: none;
            }

            * {
                transition: none !important;
            }
        }
    </style>
</head>

<body>

    <div class="background-glow"></div>

    <main class="error-card">

        <div class="icon-wrapper">
            <svg viewBox="0 0 24 24">
                <circle cx="12" cy="12" r="9"></circle>
                <path d="M12 7v6"></path>
                <path d="M12 16h.01"></path>
            </svg>
        </div>

        <div class="error-code">403</div>

        <div class="status-badge">
            <span class="status-dot"></span>
            ACCESS DENIED
        </div>

        <h1>عذراً، لا يمكنك الوصول</h1>

        <p class="description">
            لا تملك الصلاحيات المطلوبة لعرض هذه الصفحة.
            إذا كنت تعتقد أن هذا خطأ، يُرجى مراجعة مسؤول النظام.
        </p>

        <div class="divider">
            <span></span>
            <i></i>
            <span></span>
        </div>

        <a href="{{ url('/') }}" class="back-btn">
            العودة إلى الصفحه الترحيبيه

            <svg viewBox="0 0 24 24">
                <path d="M15 18l-6-6 6-6"></path>
                <path d="M9 12h12"></path>
            </svg>
        </a>

        <div class="footer-note">
            تم رفض طلب الوصول إلى هذه الصفحة
        </div>

    </main>

</body>
</html>
