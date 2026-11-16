<style>
    .home-internships {
        position: relative;
        isolation: isolate;
        overflow: hidden;
        padding: 88px 0;
        background-color: var(--primary-500, #0a65cc);
        background-image:
            radial-gradient(ellipse at 90% 12%, rgba(44, 216, 231, 0.35), transparent 48%),
            linear-gradient(112deg, #06265d 0%, rgba(5, 50, 116, 0.75) 45%, transparent 100%);
        color: #fff;
    }

    .home-internships::before {
        content: "";
        position: absolute;
        inset: 0 0 auto;
        height: 5px;
        background: linear-gradient(90deg, #ffd34e 0%, #ffd34e 28%, #66e4d4 60%, #5bc9ff 100%);
    }

    .home-internships::after {
        content: "";
        position: absolute;
        z-index: -1;
        inset-inline-end: -180px;
        bottom: -360px;
        width: 780px;
        height: 780px;
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 50%;
        box-shadow: 0 0 0 70px rgba(255, 255, 255, 0.035), 0 0 0 140px rgba(255, 255, 255, 0.025);
        pointer-events: none;
    }

    .home-internships > .container {
        position: relative;
        z-index: 1;
        max-width: 1320px;
        padding-inline: 32px;
    }

    .home-internships .internship-panel {
        display: grid;
        grid-template-columns: minmax(0, 1.02fr) minmax(0, 1fr);
        align-items: center;
        gap: 72px;
    }

    .home-internships .internship-content {
        min-width: 0;
    }

    .home-internships .internship-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        max-width: 100%;
        margin: 0 0 24px;
        padding: 9px 14px;
        border: 1px solid rgba(255, 211, 78, 0.4);
        border-radius: 50px;
        background: rgba(255, 211, 78, 0.1);
        color: #ffe49a;
        font-size: 11px;
        line-height: 1.5;
        font-weight: 600;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }

    .home-internships .internship-eyebrow svg {
        flex: 0 0 19px;
        width: 19px;
        height: 19px;
        color: #ffd34e;
    }

    .home-internships .internship-title {
        margin: 0 0 24px;
        color: #fff;
        font-size: clamp(58px, 6vw, 84px);
        line-height: 1.02;
        font-weight: 700;
        letter-spacing: -2.5px;
        overflow-wrap: break-word;
    }

    .home-internships .internship-title > span {
        display: block;
        width: fit-content;
        color: #ffd34e;
    }

    .home-internships .internship-subtitle {
        max-width: 480px;
        margin: 0 0 14px;
        color: #fff;
        font-size: 23px;
        line-height: 1.45;
        font-weight: 600;
    }

    .home-internships .internship-description {
        max-width: 495px;
        margin: 0;
        color: #d8e8fc;
        font-size: 15.5px;
        line-height: 1.8;
    }

    .home-internships .internship-benefits {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin: 28px 0 30px;
        padding: 20px 0;
        border-block: 1px solid rgba(255, 255, 255, 0.16);
        list-style: none;
    }

    .home-internships .internship-benefits li {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        color: #eaf3ff;
        font-size: 12px;
        line-height: 1.5;
        font-weight: 500;
    }

    .home-internships .internship-benefit-icon {
        display: flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #ffda6b;
        color: #183958;
    }

    .home-internships .internship-benefits li:nth-child(2) .internship-benefit-icon {
        background: #74e4cd;
    }

    .home-internships .internship-benefits li:nth-child(3) .internship-benefit-icon {
        background: #8bd7ff;
    }

    .home-internships .internship-benefit-icon svg {
        width: 21px;
        height: 21px;
    }

    .home-internships .internship-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 20px;
    }

    .home-internships .internship-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 18px;
        max-width: 100%;
        min-height: 58px;
        padding: 16px 25px;
        border: 1px solid #ffd34e;
        border-radius: 12px;
        background: #ffd34e;
        box-shadow: 0 8px 24px rgba(255, 211, 78, 0.16);
        color: #102e58;
        font-size: 16px;
        line-height: 1.5;
        font-weight: 700;
        text-align: center;
        text-decoration: none;
        transition: background-color 0.2s ease, box-shadow 0.2s ease, transform 0.2s ease;
    }

    .home-internships .internship-link:hover {
        background: #ffe28a;
        color: #102e58;
        box-shadow: 0 12px 28px rgba(255, 211, 78, 0.26);
        transform: translateY(-3px);
    }

    .home-internships .internship-link:focus-visible {
        outline: 3px solid #fff;
        outline-offset: 5px;
    }

    .home-internships .internship-link svg {
        flex: 0 0 22px;
        width: 22px;
        height: 22px;
    }

    .home-internships .internship-audience {
        max-width: 155px;
        color: #d8e8fc;
        font-size: 12.5px;
        line-height: 1.7;
    }

    .home-internships .internship-visual {
        position: relative;
        min-width: 0;
        margin-top: 20px;
        isolation: isolate;
    }

    .home-internships .internship-image-frame {
        position: relative;
        overflow: hidden;
        padding-top: 32px;
        border: 5px solid rgba(255, 255, 255, 0.24);
        border-radius: 36px;
        background: linear-gradient(135deg, #51d9f1 0%, #9aefd5 58%, #ffedb1 100%);
        box-shadow: 0 26px 60px rgba(0, 21, 60, 0.3);
        transform: rotate(-2deg);
    }

    .home-internships .internship-image-frame::before {
        content: "";
        position: absolute;
        top: -110px;
        inset-inline-end: -60px;
        width: 280px;
        height: 280px;
        border: 30px solid rgba(255, 255, 255, 0.28);
        border-radius: 50%;
        pointer-events: none;
    }

    .home-internships .internship-photo {
        position: relative;
        z-index: 1;
        display: block;
        width: 100%;
        height: auto;
        object-fit: contain;
    }

    .home-internships .internship-spark {
        position: absolute;
        z-index: 2;
        top: 36px;
        inset-inline-start: -24px;
        width: 44px;
        height: 44px;
        color: #ffda6b;
        transform: rotate(12deg);
        filter: drop-shadow(0 4px 12px rgba(8, 45, 89, 0.2));
    }

    .home-internships .internship-photo-label {
        position: absolute;
        z-index: 3;
        top: -26px;
        inset-inline-end: 6px;
        display: inline-flex;
        align-items: center;
        gap: 10px;
        max-width: calc(100% - 20px);
        padding: 10px 16px 10px 10px;
        border-radius: 16px;
        background: #fff;
        color: #173d6a;
        font-size: 13px;
        line-height: 1.5;
        font-weight: 600;
        box-shadow: 0 12px 28px rgba(0, 21, 60, 0.18);
        transform: rotate(3deg);
    }

    .home-internships .internship-label-icon {
        display: flex;
        flex: 0 0 36px;
        align-items: center;
        justify-content: center;
        width: 36px;
        height: 36px;
        border-radius: 10px;
        background: #fff0b9;
        color: #173d6a;
    }

    .home-internships .internship-label-icon svg {
        width: 24px;
        height: 24px;
    }

    .home-internships .internship-photo-caption {
        position: relative;
        z-index: 2;
        display: flex;
        align-items: center;
        gap: 14px;
        margin: -12px 22px 0;
        padding: 18px;
        border: 1px solid rgba(255, 255, 255, 0.8);
        border-radius: 18px;
        background: #fff;
        box-shadow: 0 20px 40px rgba(0, 21, 60, 0.2);
    }

    .home-internships .internship-caption-icon {
        display: flex;
        flex: 0 0 46px;
        align-items: center;
        justify-content: center;
        width: 46px;
        height: 46px;
        border-radius: 14px;
        background: #dcf9ef;
        color: #12705a;
    }

    .home-internships .internship-caption-icon svg {
        width: 25px;
        height: 25px;
    }

    .home-internships .internship-photo-caption p {
        margin: 0 0 5px;
        color: #173454;
        font-size: 15px;
        line-height: 1.4;
        font-weight: 700;
    }

    .home-internships .internship-photo-caption div > span {
        display: block;
        color: #5e6670;
        font-size: 12px;
        line-height: 1.5;
    }

    body[dir="rtl"] .home-internships .internship-link svg {
        transform: rotate(180deg);
    }

    @media (max-width: 1199px) {
        .home-internships {
            padding: 72px 0;
        }

        .home-internships .internship-panel {
            gap: 48px;
        }

        .home-internships .internship-benefits {
            gap: 14px;
        }

        .home-internships .internship-benefits li {
            flex-direction: column;
            align-items: flex-start;
        }
    }

    @media (max-width: 991px) {
        .home-internships .internship-panel {
            grid-template-columns: minmax(0, 1fr);
            gap: 52px;
        }

        .home-internships .internship-title {
            font-size: 72px;
        }

        .home-internships .internship-subtitle,
        .home-internships .internship-description {
            max-width: 580px;
        }

        .home-internships .internship-benefits {
            max-width: 580px;
        }

        .home-internships .internship-benefits li {
            flex-direction: row;
            align-items: center;
        }

        .home-internships .internship-visual {
            width: 100%;
            max-width: 640px;
            margin: 12px auto 0;
        }

        .home-internships .internship-image-frame {
            transform: none;
        }
    }

    @media (max-width: 575px) {
        .home-internships {
            padding: 48px 0;
        }

        .home-internships > .container {
            padding-inline: 24px;
        }

        .home-internships .internship-panel {
            gap: 44px;
        }

        .home-internships .internship-eyebrow {
            gap: 7px;
            margin-bottom: 22px;
            padding: 8px 11px;
            font-size: 10px;
            letter-spacing: 1px;
        }

        .home-internships .internship-title {
            margin-bottom: 20px;
            font-size: clamp(48px, 13vw, 68px);
            letter-spacing: -1.8px;
        }

        .home-internships .internship-subtitle {
            font-size: 20px;
        }

        .home-internships .internship-description {
            font-size: 14px;
        }

        .home-internships .internship-benefits {
            gap: 12px;
            margin: 24px 0 26px;
            padding: 18px 0;
        }

        .home-internships .internship-benefits li {
            flex-direction: column;
            align-items: flex-start;
            gap: 9px;
            font-size: 11px;
        }

        .home-internships .internship-actions {
            gap: 14px;
        }

        .home-internships .internship-link {
            width: 100%;
            font-size: 15px;
        }

        .home-internships .internship-audience {
            max-width: none;
            width: 100%;
            text-align: center;
        }

        .home-internships .internship-image-frame {
            padding-top: 24px;
            border-width: 4px;
            border-radius: 26px;
        }

        .home-internships .internship-spark {
            top: 26px;
            inset-inline-start: -14px;
            width: 30px;
            height: 30px;
        }

        .home-internships .internship-photo-label {
            top: -28px;
            inset-inline-end: 4px;
            gap: 8px;
            padding: 8px 12px 8px 8px;
            border-radius: 12px;
            font-size: 11px;
        }

        .home-internships .internship-label-icon {
            flex-basis: 30px;
            width: 30px;
            height: 30px;
            border-radius: 8px;
        }

        .home-internships .internship-label-icon svg {
            width: 21px;
            height: 21px;
        }

        .home-internships .internship-photo-caption {
            gap: 10px;
            margin: -6px 10px 0;
            padding: 13px;
            border-radius: 14px;
        }

        .home-internships .internship-caption-icon {
            flex-basis: 38px;
            width: 38px;
            height: 38px;
            border-radius: 11px;
        }

        .home-internships .internship-photo-caption p {
            font-size: 12px;
        }

        .home-internships .internship-photo-caption div > span {
            font-size: 10.5px;
        }
    }

    @media (max-width: 359px) {
        .home-internships > .container {
            padding-inline: 18px;
        }

        .home-internships .internship-title {
            font-size: 46px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .home-internships .internship-link {
            transition: none;
        }

        .home-internships .internship-link:hover {
            transform: none;
        }
    }
</style>
