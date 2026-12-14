<style>
    /* "Jobs for Women" home section: the site's own blue-on-white theme. It
       sits in #desktop only, so it shows on desktop and tablet widths. */
    .home-women-jobs {
        --wj-blue: var(--primary-500, #0a65cc);
        --wj-blue-dark: #0851a3;
        --wj-blue-soft: #e7f0fa;
        --wj-ink: #18191c;
        --wj-text: #5e6670;
        --wj-muted: #767f8c;
        --wj-line: #e4e5e8;
        position: relative;
        isolation: isolate;
        overflow: hidden;
        padding: 88px 0;
        background:
            radial-gradient(ellipse at 8% 18%, rgba(10, 101, 204, 0.08), transparent 46%),
            linear-gradient(180deg, #f5f9fe 0%, #ffffff 100%);
        color: var(--wj-ink);
    }

    .home-women-jobs::after {
        content: "";
        position: absolute;
        z-index: -1;
        inset-inline-start: -220px;
        bottom: -380px;
        width: 760px;
        height: 760px;
        border: 1px solid rgba(10, 101, 204, 0.1);
        border-radius: 50%;
        box-shadow: 0 0 0 70px rgba(10, 101, 204, 0.03), 0 0 0 140px rgba(10, 101, 204, 0.02);
        pointer-events: none;
    }

    .home-women-jobs > .container {
        position: relative;
        z-index: 1;
        max-width: 1320px;
        padding-inline: 32px;
    }

    .home-women-jobs .women-jobs-panel {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(0, 1.02fr);
        grid-template-areas: "visual content";
        align-items: center;
        gap: 72px;
    }

    .home-women-jobs .women-jobs-content {
        grid-area: content;
        min-width: 0;
    }

    .home-women-jobs .women-jobs-visual {
        grid-area: visual;
        position: relative;
        min-width: 0;
        padding: 26px 0 26px 26px;
    }

    .home-women-jobs .women-jobs-eyebrow {
        display: inline-flex;
        align-items: center;
        gap: 9px;
        max-width: 100%;
        margin: 0 0 24px;
        padding: 9px 14px;
        border: 1px solid rgba(10, 101, 204, 0.2);
        border-radius: 50px;
        background: var(--wj-blue-soft);
        color: var(--wj-blue);
        font-size: 11px;
        line-height: 1.5;
        font-weight: 600;
        letter-spacing: 1.5px;
        text-transform: uppercase;
    }

    .home-women-jobs .women-jobs-eyebrow svg {
        flex: 0 0 17px;
        width: 17px;
        height: 17px;
    }

    .home-women-jobs .women-jobs-title {
        margin: 0 0 24px;
        color: var(--wj-ink);
        font-size: clamp(54px, 5.6vw, 78px);
        line-height: 1.02;
        font-weight: 700;
        letter-spacing: -2.5px;
        overflow-wrap: break-word;
    }

    .home-women-jobs .women-jobs-title > span {
        display: block;
        width: fit-content;
        color: var(--wj-blue);
    }

    .home-women-jobs .women-jobs-subtitle {
        max-width: 480px;
        margin: 0 0 14px;
        color: var(--wj-ink);
        font-size: 22px;
        line-height: 1.45;
        font-weight: 600;
    }

    .home-women-jobs .women-jobs-description {
        max-width: 505px;
        margin: 0;
        color: var(--wj-text);
        font-size: 15.5px;
        line-height: 1.8;
    }

    .home-women-jobs .women-jobs-benefits {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 18px;
        margin: 28px 0 30px;
        padding: 20px 0;
        border-block: 1px solid var(--wj-line);
        list-style: none;
    }

    .home-women-jobs .women-jobs-benefits li {
        display: flex;
        align-items: center;
        gap: 10px;
        min-width: 0;
        color: var(--wj-ink);
        font-size: 13px;
        line-height: 1.4;
        font-weight: 500;
    }

    .home-women-jobs .women-jobs-benefit-icon {
        display: grid;
        flex: 0 0 36px;
        width: 36px;
        height: 36px;
        place-items: center;
        border-radius: 9px;
        background: var(--wj-blue-soft);
        color: var(--wj-blue);
    }

    .home-women-jobs .women-jobs-benefit-icon svg {
        width: 19px;
        height: 19px;
    }

    .home-women-jobs .women-jobs-actions {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: 18px 22px;
    }

    .home-women-jobs .women-jobs-link {
        display: inline-flex;
        align-items: center;
        gap: 12px;
        min-height: 56px;
        padding: 0 26px;
        border-radius: 6px;
        background: var(--wj-blue);
        box-shadow: 0 12px 26px rgba(10, 101, 204, 0.24);
        color: #fff;
        font-size: 16px;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.2s ease, transform 0.2s ease, box-shadow 0.2s ease;
    }

    .home-women-jobs .women-jobs-link svg {
        width: 20px;
        height: 20px;
        transition: transform 0.2s ease;
    }

    .home-women-jobs .women-jobs-link:hover,
    .home-women-jobs .women-jobs-link:focus-visible {
        background: var(--wj-blue-dark);
        color: #fff;
        transform: translateY(-2px);
        box-shadow: 0 16px 30px rgba(10, 101, 204, 0.3);
    }

    .home-women-jobs .women-jobs-link:hover svg,
    .home-women-jobs .women-jobs-link:focus-visible svg {
        transform: translateX(3px);
    }

    .home-women-jobs .women-jobs-link:focus-visible,
    .home-women-jobs .women-jobs-list a:focus-visible,
    .home-women-jobs .women-jobs-card-foot:focus-visible {
        outline: 3px solid rgba(10, 101, 204, 0.35);
        outline-offset: 3px;
    }

    .home-women-jobs .women-jobs-count {
        color: var(--wj-text);
        font-size: 14px;
        line-height: 1.4;
    }

    .home-women-jobs .women-jobs-count strong {
        color: var(--wj-blue);
        font-size: 18px;
        font-weight: 700;
    }

    /* Card of the latest women-only jobs */
    .home-women-jobs .women-jobs-card {
        position: relative;
        padding: 26px;
        border: 1px solid var(--wj-line);
        border-radius: 16px;
        background: #fff;
        box-shadow: 0 24px 60px rgba(24, 25, 28, 0.08), 0 2px 6px rgba(24, 25, 28, 0.04);
    }

    .home-women-jobs .women-jobs-card::before {
        content: "";
        position: absolute;
        z-index: -1;
        inset: -26px auto auto -26px;
        width: 62%;
        height: 72%;
        border-radius: 22px;
        background: linear-gradient(135deg, var(--wj-blue) 0%, #3d8be0 100%);
        opacity: 0.12;
    }

    .home-women-jobs .women-jobs-card-head {
        display: flex;
        align-items: center;
        gap: 14px;
        padding-bottom: 18px;
        border-bottom: 1px solid var(--wj-line);
    }

    .home-women-jobs .women-jobs-card-icon {
        display: grid;
        flex: 0 0 46px;
        width: 46px;
        height: 46px;
        place-items: center;
        border-radius: 10px;
        background: var(--wj-blue);
        color: #fff;
    }

    .home-women-jobs .women-jobs-card-icon svg {
        width: 22px;
        height: 22px;
    }

    .home-women-jobs .women-jobs-card-head p {
        margin: 0 0 2px;
        color: var(--wj-ink);
        font-size: 17px;
        line-height: 1.35;
        font-weight: 600;
    }

    .home-women-jobs .women-jobs-card-note {
        color: var(--wj-muted);
        font-size: 13px;
    }

    .home-women-jobs .women-jobs-list {
        margin: 0;
        padding: 6px 0 0;
        list-style: none;
    }

    .home-women-jobs .women-jobs-list li + li {
        border-top: 1px solid var(--wj-line);
    }

    .home-women-jobs .women-jobs-list a {
        display: flex;
        align-items: center;
        gap: 14px;
        margin: 0 -12px;
        padding: 14px 12px;
        border-radius: 10px;
        color: inherit;
        text-decoration: none;
        transition: background-color 0.2s ease;
    }

    .home-women-jobs .women-jobs-list a:hover {
        background: #f5f9fe;
    }

    .home-women-jobs .women-jobs-list img,
    .home-women-jobs .women-jobs-logo {
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        border-radius: 8px;
        object-fit: cover;
    }

    .home-women-jobs .women-jobs-logo {
        display: grid;
        place-items: center;
        background: var(--wj-blue-soft);
        color: var(--wj-blue);
        font-size: 18px;
        font-weight: 700;
    }

    .home-women-jobs .women-jobs-job {
        display: grid;
        flex: 1 1 auto;
        gap: 3px;
        min-width: 0;
    }

    .home-women-jobs .women-jobs-job strong,
    .home-women-jobs .women-jobs-job span {
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
    }

    .home-women-jobs .women-jobs-job strong {
        color: var(--wj-ink);
        font-size: 15px;
        font-weight: 600;
    }

    .home-women-jobs .women-jobs-list a:hover strong {
        color: var(--wj-blue);
    }

    .home-women-jobs .women-jobs-job span {
        color: var(--wj-muted);
        font-size: 13px;
    }

    .home-women-jobs .women-jobs-type {
        flex: 0 0 auto;
        padding: 5px 10px;
        border-radius: 4px;
        background: var(--wj-blue-soft);
        color: var(--wj-blue);
        font-size: 12px;
        font-weight: 600;
        white-space: nowrap;
    }

    .home-women-jobs .women-jobs-card-foot {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        margin-top: 10px;
        padding: 13px;
        border-radius: 8px;
        background: var(--wj-blue-soft);
        color: var(--wj-blue);
        font-size: 14px;
        font-weight: 600;
        text-decoration: none;
        transition: background-color 0.2s ease, color 0.2s ease;
    }

    .home-women-jobs .women-jobs-card-foot svg {
        width: 18px;
        height: 18px;
    }

    .home-women-jobs .women-jobs-card-foot:hover {
        background: var(--wj-blue);
        color: #fff;
    }

    .home-women-jobs .women-jobs-empty {
        display: grid;
        justify-items: center;
        gap: 6px;
        padding: 34px 12px 14px;
        text-align: center;
    }

    .home-women-jobs .women-jobs-empty-icon {
        display: grid;
        width: 54px;
        height: 54px;
        margin-bottom: 8px;
        place-items: center;
        border-radius: 50%;
        background: var(--wj-blue-soft);
        color: var(--wj-blue);
    }

    .home-women-jobs .women-jobs-empty-icon svg {
        width: 24px;
        height: 24px;
    }

    .home-women-jobs .women-jobs-empty-text {
        display: grid;
        justify-items: center;
        gap: 6px;
    }

    .home-women-jobs .women-jobs-empty p {
        margin: 0;
        color: var(--wj-ink);
        font-size: 16px;
        font-weight: 600;
    }

    .home-women-jobs .women-jobs-empty-note {
        max-width: 300px;
        color: var(--wj-muted);
        font-size: 14px;
        line-height: 1.6;
    }

    .home-women-jobs .women-jobs-chip {
        position: absolute;
        top: 0;
        inset-inline-end: -14px;
        display: inline-flex;
        align-items: center;
        gap: 9px;
        padding: 9px 14px 9px 9px;
        border: 1px solid var(--wj-line);
        border-radius: 50px;
        background: #fff;
        box-shadow: 0 12px 28px rgba(24, 25, 28, 0.1);
        color: var(--wj-ink);
        font-size: 13px;
        font-weight: 600;
        transform: rotate(2deg);
    }

    .home-women-jobs .women-jobs-chip-icon {
        display: grid;
        width: 30px;
        height: 30px;
        place-items: center;
        border-radius: 50%;
        background: var(--wj-blue);
        color: #fff;
    }

    .home-women-jobs .women-jobs-chip-icon svg {
        width: 17px;
        height: 17px;
    }

    /* With the photo: the picture leads and the jobs card overlaps its foot */
    .home-women-jobs .women-jobs-visual.has-photo {
        padding: 22px 0 0 22px;
    }

    .home-women-jobs .women-jobs-visual.has-photo::before {
        content: "";
        position: absolute;
        z-index: -1;
        top: 0;
        inset-inline-start: 0;
        width: 58%;
        height: 60%;
        border-radius: 22px;
        background: linear-gradient(135deg, var(--wj-blue) 0%, #3d8be0 100%);
        opacity: 0.16;
    }

    .home-women-jobs .women-jobs-photo-frame {
        position: relative;
        overflow: hidden;
        aspect-ratio: 3 / 2;
        border: 6px solid #fff;
        border-radius: 20px;
        background: var(--wj-blue-soft);
        box-shadow: 0 24px 60px rgba(24, 25, 28, 0.12);
    }

    .home-women-jobs .women-jobs-photo {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: 50% 30%;
    }

    .home-women-jobs .has-photo .women-jobs-card {
        margin: -92px 0 0 56px;
        padding: 20px 22px;
    }

    .home-women-jobs .has-photo .women-jobs-card::before {
        content: none;
    }

    .home-women-jobs .has-photo .women-jobs-card-head {
        padding-bottom: 14px;
    }

    .home-women-jobs .has-photo .women-jobs-list a {
        padding-block: 11px;
    }

    .home-women-jobs .has-photo .women-jobs-empty {
        display: flex;
        align-items: center;
        justify-items: initial;
        gap: 14px;
        padding: 16px 0 2px;
        text-align: start;
    }

    .home-women-jobs .has-photo .women-jobs-empty-icon {
        flex: 0 0 44px;
        width: 44px;
        height: 44px;
        margin: 0;
    }

    .home-women-jobs .has-photo .women-jobs-empty-icon svg {
        width: 20px;
        height: 20px;
    }

    .home-women-jobs .has-photo .women-jobs-empty-text {
        justify-items: start;
        gap: 2px;
    }

    .home-women-jobs .has-photo .women-jobs-empty p {
        font-size: 15px;
    }

    .home-women-jobs .has-photo .women-jobs-empty-note {
        max-width: none;
        font-size: 13px;
        line-height: 1.5;
    }

    .home-women-jobs .has-photo .women-jobs-chip {
        top: 4px;
    }

    @media (max-width: 1199px) {
        .home-women-jobs .women-jobs-panel {
            gap: 48px;
        }

        .home-women-jobs .women-jobs-benefits {
            gap: 12px;
        }
    }

    /* Tablet: one column, the text first and the jobs card under it */
    @media (max-width: 991px) {
        .home-women-jobs {
            padding: 72px 0;
        }

        .home-women-jobs .women-jobs-panel {
            grid-template-columns: minmax(0, 1fr);
            grid-template-areas: "content" "visual";
            gap: 44px;
        }

        .home-women-jobs .women-jobs-title {
            font-size: 64px;
        }

        .home-women-jobs .women-jobs-subtitle,
        .home-women-jobs .women-jobs-description,
        .home-women-jobs .women-jobs-benefits {
            max-width: 600px;
        }

        .home-women-jobs .women-jobs-visual {
            width: 100%;
            max-width: 620px;
            margin: 0 auto;
        }

        .home-women-jobs .women-jobs-chip {
            inset-inline-end: 0;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .home-women-jobs .women-jobs-link,
        .home-women-jobs .women-jobs-link svg,
        .home-women-jobs .women-jobs-list a,
        .home-women-jobs .women-jobs-card-foot {
            transition: none;
        }

        .home-women-jobs .women-jobs-link:hover,
        .home-women-jobs .women-jobs-link:focus-visible {
            transform: none;
        }
    }
</style>
