/**
 * AqTide Installer 0.1.85 独立脚本。
 *
 * 安装器采用 Progressive Enhancement：服务器端仍然可以完整提交与跳转，
 * 浏览器支持 Fetch / History API 时则在同一页面外壳内更新安装阶段，尽量做到无感刷新。
 */
(() => {
    'use strict';

    const navigation = {
        controller: null,
        licenseTimer: null,
        currentProgress: null,
        busy: false,
        progressFrame: null,
        progressFrameAnimate: false,
        finalInstallStarted: false,
        transactionFrame: null,
        transactionDisplayed: 1,
        transactionTarget: 1,
        transactionLastTime: 0,
        transactionState: 'running',
        transactionCompletion: null,
        transactionTaskSeen: new Set(),
        transactionTaskQueue: [],
        transactionRenderedTasks: [],
        transactionTaskTimer: null,
        transactionTableBadgeTimer: null,
        installerBridge: { setup: false, progress: false, cleanup: false },
    };

    let runtime = readRuntime();
    const databaseDraftStorageKey = 'aqtide.database-draft.v1';
    let databaseDraftSyncTimer = null;

    // ==================== 开始：触控设备渲染稳定标记 ====================
    const touchDevice = navigator.maxTouchPoints > 0
        || window.matchMedia('(pointer: coarse)').matches
        || window.matchMedia('(hover: none)').matches;
    document.documentElement.classList.toggle('is-touch-device', touchDevice);
    // ==================== 结束：触控设备渲染稳定标记 ====================

    // ==================== 开始：欢迎标题无光标循环打字 ====================
    function initWelcomeTitleTypewriter() {
        if (document.body.dataset.step !== '1'
            || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            return;
        }

        const title = document.querySelector('#welcome-title');
        if (!(title instanceof HTMLElement) || title.dataset.typewriterReady === '1') {
            return;
        }

        const text = title.textContent?.trim() || '';
        const characters = Array.from(text);
        if (characters.length < 2) {
            return;
        }

        title.dataset.typewriterReady = '1';
        title.setAttribute('aria-label', text);
        title.classList.add('is-typewriting');

        const measure = document.createElement('span');
        measure.className = 'welcome-title__measure';
        measure.setAttribute('aria-hidden', 'true');
        measure.textContent = text;
        const typed = document.createElement('span');
        typed.className = 'welcome-title__typed';
        typed.setAttribute('aria-hidden', 'true');
        title.replaceChildren(measure, typed);
        typed.textContent = text;

        let index = characters.length;
        let direction = -1;
        const tick = () => {
            if (document.hidden) {
                window.setTimeout(tick, 800);
                return;
            }

            typed.textContent = characters.slice(0, index).join('');

            if (index === characters.length && direction === 1) {
                direction = -1;
                window.setTimeout(tick, 1450);
                return;
            }

            if (index === 1 && direction === -1) {
                direction = 1;
                window.setTimeout(tick, 620);
                return;
            }

            index += direction;
            window.setTimeout(tick, direction === 1 ? 68 : 42);
        };

        window.setTimeout(tick, 900);
    }
    // ==================== 结束：欢迎标题无光标循环打字 ====================

    // ==================== 开始：无感步骤导航 ====================
    function initWelcomeClock() {
        if (document.body.dataset.step !== '1') return;
        const clock = document.querySelector('[data-welcome-clock]');
        const time = clock?.querySelector('[data-clock-time]');
        const weekday = clock?.querySelector('[data-clock-weekday]');
        const weekdayIndex = clock?.querySelector('[data-clock-weekday-index]');
        const weekdayEnglish = clock?.querySelector('[data-clock-weekday-en]');
        const date = clock?.querySelector('[data-clock-date]');
        if (!(clock instanceof HTMLElement) || !(time instanceof HTMLTimeElement)
            || !(weekday instanceof HTMLElement) || !(weekdayIndex instanceof HTMLElement)
            || !(weekdayEnglish instanceof HTMLElement) || !(date instanceof HTMLTimeElement)
            || clock.dataset.clockReady === '1') return;

        clock.dataset.clockReady = '1';
        const locale = document.documentElement.lang || 'zh-CN';
        const weekdayNames = ['日', '一', '二', '三', '四', '五', '六'];
        const localWeekday = new Intl.DateTimeFormat(locale, { weekday: 'long' });
        const englishWeekday = new Intl.DateTimeFormat('en-US', { weekday: 'long' });
        const pad = (value) => String(value).padStart(2, '0');
        const update = () => {
            const now = new Date();
            const year = now.getFullYear();
            const month = pad(now.getMonth() + 1);
            const day = pad(now.getDate());
            const hours = pad(now.getHours());
            const minutes = pad(now.getMinutes());
            const seconds = pad(now.getSeconds());
            time.textContent = `${hours}:${minutes}:${seconds}`;
            time.dateTime = `${year}-${month}-${day}T${hours}:${minutes}:${seconds}`;
            weekday.textContent = localWeekday.format(now);
            weekdayIndex.textContent = `(${weekdayNames[now.getDay()]})`;
            weekdayEnglish.textContent = englishWeekday.format(now);
            date.textContent = `${year}-${month}-${day}`;
            date.dateTime = `${year}-${month}-${day}`;
        };
        const tick = () => {
            update();
            window.setTimeout(tick, document.hidden ? 800 : 1020 - (Date.now() % 1000));
        };
        tick();
    }

    function initWelcomeFontGate() {
        if (document.body.dataset.step !== '1') return;
        const root = document.querySelector('[data-installer-root].welcome-fonts-pending');
        if (!(root instanceof HTMLElement)) return;

        const reveal = () => {
            window.requestAnimationFrame(() => {
                root.classList.remove('welcome-fonts-pending');
                root.classList.add('welcome-fonts-ready');
            });
        };
        const fontsReady = document.fonts?.load
            ? Promise.all([
                document.fonts.load('400 16px "AqTide Alibaba Iconfont"'),
                document.fonts.load('400 40px "AqTide Pixel LCD7"'),
            ]).catch(() => undefined)
            : Promise.resolve();

        Promise.race([
            fontsReady,
            new Promise((resolve) => window.setTimeout(resolve, 1400)),
        ]).then(reveal);
    }

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element
            ? event.target.closest('a[href]')
            : null;

        if (!(link instanceof HTMLAnchorElement) || !shouldHandleLink(event, link)) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        if (!isInstallerNavigationUrl(url)) {
            return;
        }

        const shouldClearDatabaseDraft = document.body.dataset.step === '4' && url.searchParams.get('step') === '3';
        if (shouldClearDatabaseDraft) {
            clearDatabaseDraft();
        }

        const isEnvironmentRefresh = link.matches('[data-check-refresh]');
        if (isEnvironmentRefresh) {
            setEnvironmentRefreshState(link, 'checking');
            document.querySelector('[data-installer-root]')?.classList.add('is-check-refresh');
        }

        event.preventDefault();
        const navigate = () => navigateInstaller(url, {
            method: 'GET',
            historyMode: 'push',
        }).then((navigated) => {
            if (navigated && isEnvironmentRefresh) {
                clearEnvironmentRefreshQuery();
            }
            if (!navigated && isEnvironmentRefresh && document.contains(link)) {
                setEnvironmentRefreshState(link, 'error');
            }
        });

        if (shouldClearDatabaseDraft) {
            void clearDatabaseDraftOnServer().finally(navigate);
        } else {
            void navigate();
        }
    });

    document.addEventListener('toggle', (event) => {
        const card = event.target instanceof HTMLDetailsElement && event.target.matches('.check-card')
            ? event.target
            : null;
        if (!(card instanceof HTMLDetailsElement) || !card.open) {
            return;
        }

        window.requestAnimationFrame(() => {
            const content = document.querySelector('#install-content');
            const summary = card.querySelector(':scope > summary');
            if (!(content instanceof HTMLElement) || !(summary instanceof HTMLElement)) {
                return;
            }

            const contentRect = content.getBoundingClientRect();
            const summaryRect = summary.getBoundingClientRect();
            const topInset = 16;
            const bottomInset = 16;
            let offset = 0;

            if (summaryRect.top < contentRect.top + topInset) {
                offset = summaryRect.top - contentRect.top - topInset;
            } else if (summaryRect.bottom > contentRect.bottom - bottomInset) {
                offset = summaryRect.bottom - contentRect.bottom + bottomInset;
            }

            if (Math.abs(offset) < 1) {
                return;
            }

            const scrollTarget = content.scrollHeight > content.clientHeight ? content : window;
            scrollTarget.scrollBy({ top: offset, behavior: 'auto' });
        });
    }, true);

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        if (!shouldHandleForm(form)) {
            return;
        }

        // 数据库页的第一次“下一步”只负责进入连接信息填写，不提前提交空字段。
        // 第二次点击时已经处于配置态，再沿用原有的校验与服务器提交流程。
        if (form.id === 'database-form') {
            const configurator = form.querySelector('[data-database-configurator]');
            if (configurator instanceof HTMLElement && !configurator.classList.contains('is-configuring')) {
                const selected = form.querySelector('input[name="db_driver"]:checked');
                if (!(selected instanceof HTMLInputElement)) {
                    event.preventDefault();
                    return;
                }

                event.preventDefault();
                configurator.classList.add('is-configuring');
                persistDatabaseDraft();
                void syncDatabaseDraftToServer(form);
                syncDatabaseConfigurator(true);
                refreshInstallProgress(true);
                return;
            }
        }

        if (!form.checkValidity()) {
            event.preventDefault();
            // 禁止触发浏览器原生验证气泡；数据库页走字段级反馈，其余表单只聚焦首个无效字段。
            if (form.id === 'database-form') {
                validateDatabaseTestFields(form);
            } else {
                const invalid = form.querySelector(':invalid');
                if (invalid instanceof HTMLInputElement) {
                    focusConnectionField(invalid);
                }
            }
            return;
        }

        event.preventDefault();

        const submitter = event.submitter instanceof HTMLElement ? event.submitter : null;
        const payload = new FormData(form);
        const actionAttribute = form.getAttribute('action');
        const action = new URL(actionAttribute || window.location.href, window.location.href);

        if (submitter instanceof HTMLButtonElement) {
            submitter.classList.add('is-pending-navigation');
            submitter.disabled = true;
        }

        void navigateInstaller(action, {
            method: (form.method || 'POST').toUpperCase(),
            body: payload,
            historyMode: 'push',
            allowHardFallback: false,
        }).finally(() => {
            if (submitter instanceof HTMLButtonElement && document.contains(submitter)) {
                submitter.classList.remove('is-pending-navigation');
                submitter.disabled = false;
            }
        });
    });

    window.addEventListener('popstate', () => {
        void navigateInstaller(new URL(window.location.href), {
            method: 'GET',
            historyMode: 'none',
        });
    });

    /**
     * 在不刷新浏览器文档的前提下加载下一安装阶段。
     */
    function setEnvironmentRefreshState(link, state) {
        if (!(link instanceof HTMLAnchorElement)) {
            return;
        }

        const label = link.querySelector('[data-check-refresh-label]');
        if (state === 'checking') {
            link.classList.add('is-loading');
            link.setAttribute('aria-disabled', 'true');
            if (label) {
                label.textContent = link.dataset.checkingLabel || 'Checking…';
            }
            return;
        }

        link.classList.remove('is-loading');
        link.removeAttribute('aria-disabled');
        if (label) {
            label.textContent = link.dataset.errorLabel || 'Check failed, try again';
        }
    }

    function clearEnvironmentRefreshQuery() {
        const currentUrl = new URL(window.location.href);
        if (currentUrl.searchParams.get('check_refresh') !== '1') {
            return;
        }

        currentUrl.searchParams.delete('check_refresh');
        window.history.replaceState({ step: runtime.step }, '', currentUrl);
    }

    async function navigateInstaller(url, options = {}) {
        const method = String(options.method || 'GET').toUpperCase();
        const historyMode = options.historyMode || 'push';
        const allowHardFallback = options.allowHardFallback !== false;
        const currentRoot = document.querySelector('[data-installer-root]');

        if (!(currentRoot instanceof HTMLElement)) {
            if (method === 'GET' && allowHardFallback) {
                window.location.assign(url.toString());
            }
            return false;
        }

        if (navigation.controller instanceof AbortController) {
            navigation.controller.abort();
        }

        clearLicenseTimer();
        const controller = new AbortController();
        navigation.controller = controller;
        navigation.busy = true;
        currentRoot.classList.add('is-navigating');
        document.body.classList.add('installer-is-navigating');

        try {
            const response = await fetch(url.toString(), {
                method,
                body: method === 'GET' ? null : (options.body || null),
                credentials: 'same-origin',
                redirect: 'follow',
                signal: controller.signal,
                headers: {
                    'X-Requested-With': 'AqTideInstaller',
                    'Accept': 'text/html,application/xhtml+xml',
                },
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const contentType = response.headers.get('content-type') || '';
            if (!contentType.includes('text/html')) {
                throw new Error('Installer 返回了非 HTML 响应。');
            }

            const html = await response.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const incomingRoot = parsed.querySelector('[data-installer-root]');
            const incomingRuntime = parsed.querySelector('[data-installer-runtime]');

            if (!(incomingRoot instanceof HTMLElement) || !(incomingRuntime instanceof HTMLTemplateElement)) {
                throw new Error('Installer 页面结构不完整。');
            }

            const finalUrl = new URL(response.url || url.toString(), window.location.href);
            if (finalUrl.origin !== window.location.origin || !isInstallerNavigationUrl(finalUrl)) {
                window.location.assign(finalUrl.toString());
                return true;
            }

            const oldProgress = getCurrentProgress();
            const importedRoot = document.importNode(incomingRoot, true);
            const importedRuntime = document.importNode(incomingRuntime, true);
            const runtimeNode = document.querySelector('[data-installer-runtime]');
            const importedProgress = importedRoot.querySelector('[data-install-progress]');

            // 仅无感步骤切换从旧阶段平滑推进；浏览器整页刷新时 HTML 已直接落在真实状态，禁止从左侧重播。
            if (importedProgress instanceof HTMLElement && Number.isFinite(Number(oldProgress))) {
                importedProgress.style.setProperty('--aq-install-progress', `${Math.min(100, Math.max(0, Number(oldProgress)))}%`);
            }

            importedRoot.classList.add('is-entering');
            currentRoot.replaceWith(importedRoot);
            if (runtimeNode instanceof HTMLTemplateElement) {
                runtimeNode.replaceWith(importedRuntime);
            }

            document.documentElement.lang = parsed.documentElement.lang || document.documentElement.lang;
            document.title = parsed.title || document.title;
            document.body.dataset.step = importedRoot.dataset.step || '';

            runtime = readRuntime();
            if (historyMode === 'push') {
                window.history.pushState({ step: runtime.step }, '', finalUrl);
            } else if (historyMode === 'replace') {
                window.history.replaceState({ step: runtime.step }, '', finalUrl);
            }

            initPage(oldProgress, true);

            window.requestAnimationFrame(() => {
                importedRoot.classList.remove('is-entering');
            });

            return true;
        } catch (error) {
            if (error instanceof DOMException && error.name === 'AbortError') {
                return false;
            }

            const activeRoot = document.querySelector('[data-installer-root]');
            activeRoot?.classList.remove('is-navigating');
            showNavigationError(runtime.networkError || '网络请求失败，请重试。');

            if (method === 'GET' && allowHardFallback) {
                window.setTimeout(() => {
                    window.location.assign(url.toString());
                }, 220);
            }

            return false;
        } finally {
            if (navigation.controller === controller) {
                navigation.controller = null;
            }
            navigation.busy = false;
            document.body.classList.remove('installer-is-navigating');
            document.querySelector('[data-installer-root]')?.classList.remove('is-navigating');
        }
    }

    /**
     * 判断链接是否允许由 Installer 无感导航接管。
     */
    function shouldHandleLink(event, link) {
        if (
            event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
            || link.target === '_blank'
            || link.hasAttribute('download')
            || link.getAttribute('aria-disabled') === 'true'
        ) {
            return false;
        }

        return true;
    }

    /**
     * Installer 内部阶段表单统一使用 Fetch 提交；普通外部表单不接管。
     */
    function shouldHandleForm(form) {
        return form.id === 'license-accept-form'
            || form.id === 'license-reject-form'
            || form.id === 'database-form'
            || form.id === 'site-form'
            || form.id === 'review-confirm-form';
    }

    /**
     * 只接管当前 Installer 路径，离开站点或进入正式首页时继续使用普通导航。
     */
    function isInstallerNavigationUrl(url) {
        const target = normalizeInstallerPath(url.pathname);
        const base = normalizeInstallerPath(readInstallerBaseUrl().pathname);
        return url.origin === window.location.origin && target === base;
    }

    function installerUrl(step = 1, locale = runtime.locale || 'zh-CN', extra = {}) {
        const url = readInstallerBaseUrl();
        const normalizedStep = Math.min(7, Math.max(1, Number(step) || 1));

        if (normalizedStep > 1) {
            url.searchParams.set('step', String(normalizedStep));
        }
        if (locale) {
            url.searchParams.set('locale', String(locale));
        }
        Object.entries(extra).forEach(([key, value]) => {
            if (value !== null && value !== undefined && value !== '') {
                url.searchParams.set(key, String(value));
            }
        });

        return url;
    }

    function readInstallerBaseUrl() {
        const base = typeof runtime.baseUrl === 'string' && runtime.baseUrl !== ''
            ? runtime.baseUrl
            : '/install/';
        return new URL(base, window.location.origin);
    }

    function normalizeInstallerPath(pathname) {
        return pathname.replace(/\/index\.php$/, '').replace(/\/$/, '') || '/';
    }
    // ==================== 结束：无感步骤导航 ====================

    // ==================== 开始：当前页面交互初始化 ====================
    function initPage(fromProgress = null, animateProgress = false) {
        runtime = readRuntime();
        initDatabaseConfigurator();
        initInstallProgress(fromProgress, animateProgress);
        // 草稿标记只负责撑过 CSS 首帧；数据库表单和进度已经同步后再移除，
        // 避免刷新时在同一帧内先后计算“选择态/填写态”的两套布局。
        document.documentElement.classList.remove('has-database-draft');
        initLicenseGate();
        initPasswordStrength();
        initReviewModal();
        initDatabaseTestModal();
        initDeleteModal();
        initFinalInstall();
    }

    /**
     * 从页面中的纯 JSON 节点读取 Installer Runtime，避免动态换页依赖脚本重新执行。
     */
    function readRuntime() {
        const node = document.querySelector('[data-installer-runtime]');
        if (!(node instanceof HTMLTemplateElement)) {
            return {};
        }

        try {
            return JSON.parse(node.content.textContent || '{}');
        } catch (_error) {
            return {};
        }
    }
    // ==================== 结束：当前页面交互初始化 ====================


    // ==================== 开始：安装阶段实时轨道 ====================
    /**
     * 顶部轨道表达“真实安装状态”，不再展示人为写死的 24% / 52% / 78%。
     * 浏览器整页刷新直接落在当前状态；只有真实完成度向前增加时才平滑推进；刷新、回退和完成度下降均静态落位。
     */
    function initInstallProgress(fromProgress = null, animateProgress = false) {
        const progress = document.querySelector('[data-install-progress]');
        if (!(progress instanceof HTMLElement)) {
            navigation.currentProgress = null;
            return;
        }

        const state = computeInstallProgress(progress);

        // 硬刷新 / 直接访问：服务端首屏已经输出准确 --aq-install-progress。
        // 这里绝不再次 setProperty 改写几何位置，只同步非几何元数据，避免刷新后出现 0% → 当前值的二次绘制。
        if (!animateProgress) {
            const value = Math.min(100, Math.max(0, Number(state.target) || 0));
            navigation.currentProgress = value;
            progress.style.setProperty('--aq-install-progress', `${value}%`);
            progress.dataset.progress = String(value);
            const bar = progress.querySelector('[role="progressbar"]');
            bar?.setAttribute('aria-valuenow', String(Math.round(value)));
            bar?.setAttribute('aria-valuetext', state.status);
            const statusNode = progress.querySelector('[data-progress-status]');
            if (statusNode instanceof HTMLElement) {
                statusNode.textContent = state.status;
            }
            progress.classList.toggle('is-complete', value >= 99.5);
            return;
        }

        const start = Number.isFinite(Number(fromProgress))
            ? Math.min(100, Math.max(0, Number(fromProgress)))
            : state.target;
        const shouldAdvance = state.target > start + 0.1;

        // 用户触发的无感步骤切换只允许向前补间；回退步骤仍静态落位。
        if (!shouldAdvance) {
            applyInstallProgress(progress, state.target, state.status, false);
            return;
        }

        applyInstallProgress(progress, start, state.status, false);
        window.requestAnimationFrame(() => {
            window.requestAnimationFrame(() => {
                applyInstallProgress(progress, state.target, state.status, true);
            });
        });
    }

    function refreshInstallProgress(animate = true) {
        const progress = document.querySelector('[data-install-progress]');
        if (!(progress instanceof HTMLElement)) {
            return;
        }

        const state = computeInstallProgress(progress);
        const current = readStoredProgress(progress);
        const shouldAdvance = Boolean(animate) && state.target > current + 0.1;

        // 完成度下降（例如删除输入内容、切回上一步）只静态回落，绝不播放反向补间，避免出现从右向左“倒放”的进度动画。
        applyInstallProgress(progress, state.target, state.status, shouldAdvance);
    }

    function applyInstallProgress(progress, target, status, animate) {
        const value = Math.min(100, Math.max(0, Number(target) || 0));
        if (!animate) {
            progress.classList.remove('is-advancing');
        } else {
            progress.classList.add('is-advancing');
        }
        progress.style.setProperty('--aq-install-progress', `${value}%`);
        progress.dataset.progress = String(value);
        navigation.currentProgress = value;

        const bar = progress.querySelector('[role="progressbar"]');
        bar?.setAttribute('aria-valuenow', String(Math.round(value)));
        bar?.setAttribute('aria-valuetext', status);

        const statusNode = progress.querySelector('[data-progress-status]');
        if (statusNode instanceof HTMLElement) {
            statusNode.textContent = status;
        }

        progress.classList.toggle('is-complete', value >= 99.5);
        if (animate) {
            window.setTimeout(() => {
                if (document.contains(progress)) {
                    progress.classList.remove('is-advancing');
                }
            }, 360);
        }
    }

    function computeInstallProgress(progress) {
        const step = Math.min(7, Math.max(2, Number(progress.dataset.progressStep || runtime.step || 2)));

        if (step === 2) {
            const checkbox = document.querySelector('#license-agreement-confirm');
            const ready = Boolean(runtime.licenseReady);
            const confirmed = ready && checkbox instanceof HTMLInputElement && checkbox.checked;
            // 许可倒计时与勾选状态只更新文字/按钮，阶段轨道位置保持稳定。
            return {
                target: 14,
                status: ready
                    ? String(runtime.progressLicenseConfirm || '')
                    : String(runtime.progressLicenseReading || ''),
            };
        }

        if (step === 3) {
            return {
                target: Number(progress.dataset.progress || 34),
                status: progress.querySelector('[data-progress-status]')?.textContent?.trim()
                    || runtime.progressEnvironmentChecking
                    || '正在核验',
            };
        }

        if (step === 4) {
            const selected = document.querySelector('input[name="db_driver"]:checked');
            return {
                target: selected instanceof HTMLInputElement ? 52 : 48,
                status: selected instanceof HTMLInputElement
                    ? (runtime.progressDatabaseFill || '填写数据库连接')
                    : (runtime.progressDatabaseSelect || '选择数据服务'),
            };
        }

        if (step === 5) {
            return { target: 66, status: runtime.progressSiteFill || '填写站点与管理员' };
        }
        if (step === 6) {
            return { target: 82, status: runtime.progressReview || '核对安装信息' };
        }
        return { target: 94, status: runtime.progressInstalling || '正在安全安装' };
    }

    function getCurrentProgress() {
        const progress = document.querySelector('[data-install-progress]');
        if (progress instanceof HTMLElement) {
            return readStoredProgress(progress);
        }

        return Number.isFinite(Number(navigation.currentProgress))
            ? Number(navigation.currentProgress)
            : 0;
    }

    function readStoredProgress(progress) {
        const value = Number(progress.dataset.progress);
        if (Number.isFinite(value)) {
            return value;
        }

        return Number.isFinite(Number(navigation.currentProgress))
            ? Number(navigation.currentProgress)
            : 0;
    }

    /**
     * 高频输入统一合并到下一帧，只做一次进度计算和 DOM 写入。
     */
    function scheduleInstallProgress(animate = true) {
        navigation.progressFrameAnimate = navigation.progressFrameAnimate || Boolean(animate);
        if (navigation.progressFrame !== null) {
            return;
        }

        navigation.progressFrame = window.requestAnimationFrame(() => {
            const shouldAnimate = navigation.progressFrameAnimate;
            navigation.progressFrame = null;
            navigation.progressFrameAnimate = false;
            refreshInstallProgress(shouldAnimate);
        });
    }
    // ==================== 结束：安装阶段实时轨道 ====================

    // ==================== 开始：许可阅读门槛 ====================
    function initLicenseGate() {
        clearLicenseTimer();

        const licenseDocument = document.querySelector('#license-document');
        const licenseButton = document.querySelector('#license-accept-button');
        const licenseCountdown = document.querySelector('#license-countdown');
        const licenseCountdownText = document.querySelector('#license-countdown-text');
        const licenseFooterDot = document.querySelector('#license-footer-dot');
        const licenseFooterHint = document.querySelector('#license-footer-hint');
        const licenseConfirmation = document.querySelector('#license-confirmation');
        const licenseCheckbox = document.querySelector('#license-agreement-confirm');

        let licenseReady = Boolean(runtime.licenseReady);
        let licenseMarked = licenseReady;
        let licenseRemaining = Math.max(0, Number(runtime.licenseRemaining || 0));

        if (
            !(licenseDocument instanceof HTMLElement)
            || !(licenseButton instanceof HTMLButtonElement)
            || !(licenseCheckbox instanceof HTMLInputElement)
        ) {
            return;
        }

        const syncLicenseConfirmation = () => {
            const confirmed = licenseReady && licenseCheckbox.checked;
            licenseButton.disabled = !confirmed;

            if (licenseFooterHint && licenseReady) {
                licenseFooterHint.textContent = confirmed
                    ? String(runtime.licenseFooterConfirmed || '')
                    : String(runtime.licenseFooterReady || '');
            }

        };

        const unlockLicense = () => {
            if (licenseReady) {
                return;
            }

            licenseReady = true;
            runtime.licenseReady = true;
            runtime.licenseRemaining = 0;
            licenseCheckbox.disabled = false;
            licenseConfirmation?.classList.remove('is-disabled');
            licenseCountdown?.classList.add('is-ready');

            if (licenseCountdownText) {
                licenseCountdownText.textContent = '';
            }
            licenseCountdown?.setAttribute('aria-label', String(runtime.licenseReadComplete || ''));
            if (licenseFooterDot) {
                licenseFooterDot.classList.remove('status-dot--neutral');
                licenseFooterDot.classList.add('status-dot--good');
            }
            if (licenseFooterHint) {
                licenseFooterHint.textContent = String(runtime.licenseFooterReady || '');
            }

            // syncLicenseConfirmation() 已负责同步一次轨道，避免同一状态重复触发两套动画。
            syncLicenseConfirmation();
            clearLicenseTimer();
        };

        const markLicenseRead = async () => {
            if (licenseMarked) {
                unlockLicense();
                return;
            }

            licenseMarked = true;

            try {
                const payload = new FormData();
                payload.set('action', 'mark_license_read');
                payload.set('_token', String(runtime.csrfToken || ''));
                payload.set('locale', String(runtime.locale || 'zh-CN'));

                const response = await fetch(
                    installerUrl(2).toString(),
                    {
                        method: 'POST',
                        body: payload,
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json',
                        },
                    }
                );

                const data = await response.json();
                if (!response.ok || !data.ok) {
                    licenseMarked = false;
                    return;
                }

                unlockLicense();
            } catch (_error) {
                // 网络失败不阻断倒计时路径；用户仍可在服务器端 10 秒门槛结束后继续。
                licenseMarked = false;
            }
        };

        const reachedLicenseEnd = () => (
            licenseDocument.scrollTop + licenseDocument.clientHeight
            >= licenseDocument.scrollHeight - 12
        );

        licenseDocument.addEventListener('scroll', () => {
            if (reachedLicenseEnd()) {
                void markLicenseRead();
            }
        }, { passive: true });

        licenseCheckbox.addEventListener('change', syncLicenseConfirmation);

        if (licenseReady) {
            licenseCheckbox.disabled = false;
            licenseConfirmation?.classList.remove('is-disabled');
            syncLicenseConfirmation();
            return;
        }

        licenseCheckbox.disabled = true;
        licenseButton.disabled = true;
        navigation.licenseTimer = window.setInterval(() => {
            licenseRemaining = Math.max(0, licenseRemaining - 1);
            runtime.licenseRemaining = licenseRemaining;
            // 倒计时只更新右上角状态文字，绝不驱动顶部轨道、Stage 位移或粒子填充。
            if (licenseCountdownText) {
                licenseCountdownText.textContent = licenseRemaining > 0 ? String(licenseRemaining) : '';
            }
            licenseCountdown?.setAttribute(
                'aria-label',
                licenseRemaining > 0
                    ? String(runtime.licenseCountdown || '').replace('{seconds}', String(licenseRemaining))
                    : String(runtime.licenseReadComplete || '')
            );

            if (licenseRemaining === 0) {
                unlockLicense();
            }
        }, 1000);

        window.requestAnimationFrame(() => {
            if (reachedLicenseEnd()) {
                void markLicenseRead();
            }
        });
    }

    function clearLicenseTimer() {
        if (navigation.licenseTimer !== null) {
            window.clearInterval(navigation.licenseTimer);
            navigation.licenseTimer = null;
        }
    }
    // ==================== 结束：许可阅读门槛 ====================

    // ==================== 开始：语言菜单交互 ====================
    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        document.querySelectorAll('.locale-menu[open]').forEach((menu) => {
            if (!(menu instanceof HTMLDetailsElement)) {
                return;
            }
            if (target && menu.contains(target)) {
                return;
            }
            menu.open = false;
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key !== 'Escape') {
            return;
        }
        document.querySelectorAll('.locale-menu[open]').forEach((menu) => {
            if (menu instanceof HTMLDetailsElement) {
                menu.open = false;
            }
        });
    });
    // ==================== 结束：语言菜单交互 ====================

    // ==================== 开始：管理员密码稳定显隐 ====================
    /**
     * 使用 Installer 自己的一套常驻显隐按钮，避免 Edge/Chromium 原生 reveal 控件
     * 在点击后自动消失或与密码管理器状态不同步。两个管理员密码字段复用同一事件委托。
     */
    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element ? event.target.closest('[data-password-toggle]') : null;
        if (!(button instanceof HTMLButtonElement)) {
            return;
        }

        const wrap = button.closest('.password-input-wrap');
        const input = wrap?.querySelector('input');
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        button.classList.toggle('is-visible', reveal);
        button.setAttribute('aria-pressed', reveal ? 'true' : 'false');
        button.setAttribute(
            'aria-label',
            reveal
                ? (button.dataset.hideLabel || '隐藏密码')
                : (button.dataset.showLabel || '显示密码')
        );
        input.focus({ preventScroll: true });
    });
    // ==================== 结束：管理员密码稳定显隐 ====================

    // ==================== 开始：管理员密码实时强度 ====================
    function initPasswordStrength() {
        const input = document.querySelector('[data-password-strength-input]');
        const confirm = document.querySelector('[data-password-confirm-input]');
        if (input instanceof HTMLInputElement) {
            updatePasswordStrength(input);
        }
        if (input instanceof HTMLInputElement && confirm instanceof HTMLInputElement) {
            updatePasswordConfirmation(input, confirm);
        }
    }

    document.addEventListener('input', (event) => {
        const changed = event.target;
        if (!(changed instanceof HTMLInputElement)) {
            return;
        }

        const password = document.querySelector('[data-password-strength-input]');
        const confirm = document.querySelector('[data-password-confirm-input]');
        if (changed.matches('[data-password-strength-input]')) {
            updatePasswordStrength(changed);
        }
        if ((changed.matches('[data-password-strength-input]') || changed.matches('[data-password-confirm-input]'))
            && password instanceof HTMLInputElement
            && confirm instanceof HTMLInputElement) {
            updatePasswordConfirmation(password, confirm);
        }
    });

    function updatePasswordStrength(input) {
        const meter = input.closest('.field-row__control')?.querySelector('[data-password-strength]');
        if (!(meter instanceof HTMLElement)) {
            return;
        }

        const slot = meter.closest('.password-strength-slot');
        const label = meter.querySelector('[data-password-strength-label]');
        const icon = meter.querySelector('[data-password-strength-icon]');
        const track = meter.querySelector('.password-strength__track');
        const hint = meter.querySelector('[data-password-strength-hint]');
        const value = input.value || '';
        const length = Array.from(value).length;
        const visible = length > 0;

        meter.classList.toggle('is-visible', visible);
        if (slot instanceof HTMLElement) {
            slot.setAttribute('aria-hidden', visible ? 'false' : 'true');
        }

        if (!visible) {
            meter.dataset.level = 'empty';
            meter.dataset.score = '0';
            if (icon) icon.setAttribute('data-state', 'empty');
            if (track) track.setAttribute('aria-valuenow', '0');
            if (label) label.textContent = meter.dataset.labelEmpty || '未输入';
            if (hint) hint.textContent = meter.dataset.hintMix || '至少 8 个字符，建议混合大小写字母、数字和特殊字符。';
            return;
        }

        const classes = [
            /[a-z]/.test(value),
            /[A-Z]/.test(value),
            /[0-9]/.test(value),
            /[^A-Za-z0-9\s]/u.test(value),
        ].filter(Boolean).length;

        let score = length >= 8 ? 1 : 0;
        if (length >= 10) score += 1;
        if (length >= 12) score += 1;
        if (length >= 16) score += 1;
        score += classes;

        if (/^(.)\1+$/u.test(value) || /^(12345678|password|qwertyui|abcdefgh)$/i.test(value)) {
            score = Math.min(score, 2);
        }

        let level = 'weak';
        let text = meter.dataset.labelWeak || '弱';
        let message = length < 8
            ? (meter.dataset.hintShort || '至少需要 8 个字符。')
            : (meter.dataset.hintMix || '建议混合大小写字母、数字和特殊字符。');

        if (length >= 8 && score >= 7) {
            level = 'very-strong';
            text = meter.dataset.labelVeryStrong || '强';
            message = meter.dataset.hintGood || '密码组合良好，请妥善保存。';
        } else if (length >= 8 && score >= 5) {
            level = 'strong';
            text = meter.dataset.labelStrong || '良好';
            message = meter.dataset.hintGood || '密码组合良好，请妥善保存。';
        } else if (length >= 8 && score >= 4) {
            level = 'fair';
            text = meter.dataset.labelFair || '较弱';
        }

        meter.dataset.level = level;
        meter.dataset.score = String(level === 'very-strong' ? 4 : level === 'strong' ? 3 : level === 'fair' ? 2 : 1);
        if (icon) icon.setAttribute('data-state', level);
        if (track) track.setAttribute('aria-valuenow', meter.dataset.score);
        if (label) label.textContent = text;
        if (hint) hint.textContent = message;
    }

    function updatePasswordConfirmation(password, confirm) {
        const status = confirm.closest('.field-row__control')?.querySelector('[data-password-confirm-status]');
        if (!(status instanceof HTMLElement)) {
            return;
        }

        if (!status.dataset.empty) {
            status.dataset.empty = status.textContent?.trim() || '';
        }

        const value = confirm.value || '';
        if (value === '') {
            confirm.setCustomValidity('');
            confirm.removeAttribute('aria-invalid');
            status.dataset.state = 'empty';
            status.textContent = status.dataset.empty || '';
            return;
        }

        const matched = password.value === value;
        const message = matched
            ? (status.dataset.match || '两次密码一致。')
            : (status.dataset.mismatch || '两次密码不一致，请重新确认。');
        confirm.setCustomValidity(matched ? '' : message);
        confirm.setAttribute('aria-invalid', matched ? 'false' : 'true');
        status.dataset.state = matched ? 'match' : 'mismatch';
        status.textContent = message;
    }
    // ==================== 结束：管理员密码实时强度 ====================

    // ==================== 开始：数据库类型选择与配置切换 ====================
    document.addEventListener('change', (event) => {
        const input = event.target;
        if (!(input instanceof HTMLInputElement)) {
            return;
        }

        if (input.name === 'db_driver' || input.name === 'redis_enabled') {
            markDatabaseTestStale();
            syncDatabaseConfigurator(false);
            persistDatabaseDraft();
            refreshInstallProgress(true);
        }
    });

    document.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;
        if (!target) {
            return;
        }

        const changeButton = target.closest('#database-change');
        if (changeButton instanceof HTMLButtonElement) {
            const configurator = document.querySelector('[data-database-configurator]');
            clearDatabaseDraft();
            void clearDatabaseDraftOnServer();
            configurator?.classList.remove('is-configuring');
            markDatabaseTestStale();
            syncDatabaseConfigurator(false);
            refreshInstallProgress(true);
            document.querySelector('[data-database-choice]')?.scrollIntoView({ block: 'start', behavior: touchDevice ? 'auto' : 'smooth' });
        }
    });

    function initDatabaseConfigurator() {
        const configurator = document.querySelector('[data-database-configurator]');
        if (!(configurator instanceof HTMLElement)) {
            return;
        }

        const initialDriver = String(configurator.dataset.initialDriver || '');
        const restored = initialDriver === '' && restoreDatabaseDraft();
        if (restored) {
            configurator.classList.add('is-configuring');
        }

        if (initialDriver !== '' && document.querySelector(`input[name="db_driver"][value="${initialDriver}"]:checked`)) {
            configurator.classList.add('is-configuring');
        }

        syncDatabaseConfigurator(configurator.classList.contains('is-configuring'));
    }

    function syncDatabaseConfigurator(showDetails) {
        const configurator = document.querySelector('[data-database-configurator]');
        if (!(configurator instanceof HTMLElement)) {
            return;
        }

        const selected = document.querySelector('input[name="db_driver"]:checked');
        const redis = document.querySelector('input[name="redis_enabled"]');
        const installButton = document.querySelector('#database-next');
        const changeButton = document.querySelector('#database-change');
        const testButton = document.querySelector('#database-test');
        const databaseError = document.querySelector('[data-database-action-alert]');
        const selectedLabel = document.querySelector('[data-database-selected]');
        const redisConfig = document.querySelector('[data-redis-config]');

        document.querySelectorAll('.database-choice-card').forEach((card) => {
            const input = card.querySelector('input');
            card.classList.toggle('is-selected', input instanceof HTMLInputElement && input.checked);
        });

        const hasDriver = selected instanceof HTMLInputElement;
        if (showDetails && hasDriver) {
            configurator.classList.add('is-configuring');
        }

        if (installButton instanceof HTMLButtonElement) {
            installButton.hidden = false;
            installButton.disabled = !hasDriver
                || (configurator.classList.contains('is-configuring') && configurator.dataset.databaseConflict === '1');
        }
        if (changeButton instanceof HTMLButtonElement) {
            changeButton.hidden = !configurator.classList.contains('is-configuring');
        }
        if (testButton instanceof HTMLButtonElement) {
            testButton.hidden = !configurator.classList.contains('is-configuring');
        }
        if (databaseError instanceof HTMLElement) {
            databaseError.hidden = !configurator.classList.contains('is-configuring');
        }

        if (selectedLabel instanceof HTMLElement && hasDriver) {
            const names = { mysql: 'MySQL', mariadb: 'MariaDB', pgsql: 'PostgreSQL' };
            const name = names[selected.value] || selected.value;
            selectedLabel.textContent = name;
            selectedLabel.dataset.driver = selected.value;
        }

        const port = document.querySelector('[data-database-port]');
        if (port instanceof HTMLInputElement && hasDriver) {
            const nextDefault = selected.value === 'pgsql' ? '5432' : '3306';
            const previousDriver = String(port.dataset.driver || '');
            if (previousDriver !== selected.value && (port.value === '' || port.value === '3306' || port.value === '5432')) {
                port.value = nextDefault;
            }
            port.dataset.driver = selected.value;
        }

        const redisEnabled = redis instanceof HTMLInputElement && redis.checked && !redis.disabled;
        if (redisConfig instanceof HTMLElement) {
            redisConfig.classList.toggle('is-enabled', redisEnabled);
            redisConfig.querySelectorAll('input').forEach((field) => {
                if (field instanceof HTMLInputElement) {
                    field.disabled = !redisEnabled;
                }
            });
        }
    }

    document.addEventListener('input', (event) => {
        const field = event.target;
        if (!(field instanceof HTMLInputElement) || !field.closest('#database-form')) {
            return;
        }

        if (field.name.startsWith('db_') || field.name.startsWith('redis_')) {
            clearConnectionFieldError(field);
            markDatabaseTestStale();
            persistDatabaseDraft();
        }
    });

    function getDatabaseDraftStorage() {
        try {
            return window.sessionStorage;
        } catch (_error) {
            return null;
        }
    }

    function clearDatabaseDraft() {
        document.documentElement.classList.remove('has-database-draft');
        if (databaseDraftSyncTimer !== null) {
            window.clearTimeout(databaseDraftSyncTimer);
            databaseDraftSyncTimer = null;
        }
        const storage = getDatabaseDraftStorage();
        if (!storage) {
            return;
        }

        try {
            storage.removeItem(databaseDraftStorageKey);
        } catch (_error) {
            // 隐私模式或浏览器策略禁用 sessionStorage 时，保持页面功能可用。
        }
    }

    function databaseDraftPayload(form, action = 'save_database_draft') {
        if (!(form instanceof HTMLFormElement)) {
            return null;
        }

        const payload = new FormData();
        payload.set('action', action);
        const token = form.querySelector('input[name="_token"]');
        const locale = form.querySelector('input[name="locale"]');
        if (token instanceof HTMLInputElement) payload.set('_token', token.value);
        if (locale instanceof HTMLInputElement) payload.set('locale', locale.value);
        if (action === 'clear_database_draft') {
            return payload;
        }

        const allowed = new Set([
            'db_driver', 'db_host', 'db_port', 'db_name', 'db_user', 'db_prefix',
            'redis_enabled', 'redis_host', 'redis_port', 'redis_database', 'redis_prefix',
        ]);
        form.querySelectorAll('input[name]').forEach((field) => {
            if (!(field instanceof HTMLInputElement)
                || field.type === 'password'
                || !allowed.has(field.name)
                || field.disabled
                || (field.type === 'radio' && !field.checked)
                || (field.type === 'checkbox' && !field.checked)) {
                return;
            }
            payload.append(field.name, field.type === 'checkbox' ? '1' : field.value);
        });

        return payload;
    }

    function scheduleDatabaseDraftSync(form) {
        if (databaseDraftSyncTimer !== null) {
            window.clearTimeout(databaseDraftSyncTimer);
        }
        databaseDraftSyncTimer = window.setTimeout(() => {
            databaseDraftSyncTimer = null;
            void syncDatabaseDraftToServer(form);
        }, 240);
    }

    async function syncDatabaseDraftToServer(form) {
        const payload = databaseDraftPayload(form);
        if (!payload) {
            return false;
        }

        try {
            const response = await fetch(new URL(form.getAttribute('action') || window.location.href, window.location.href), {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'AqTideInstaller',
                    'Accept': 'application/json',
                },
            });
            return response.ok;
        } catch (_error) {
            return false;
        }
    }

    async function clearDatabaseDraftOnServer() {
        const form = document.querySelector('#database-form');
        const payload = databaseDraftPayload(form, 'clear_database_draft');
        if (!payload) {
            return false;
        }

        try {
            const response = await fetch(new URL(form.getAttribute('action') || window.location.href, window.location.href), {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'AqTideInstaller',
                    'Accept': 'application/json',
                },
            });
            return response.ok;
        } catch (_error) {
            return false;
        }
    }

    function persistDatabaseDraft() {
        const form = document.querySelector('#database-form');
        const configurator = document.querySelector('[data-database-configurator]');
        const selected = document.querySelector('input[name="db_driver"]:checked');
        const storage = getDatabaseDraftStorage();
        if (!(form instanceof HTMLFormElement)
            || !(configurator instanceof HTMLElement)
            || !(selected instanceof HTMLInputElement)) {
            return;
        }

        const fields = {};
        form.querySelectorAll('input[name]').forEach((field) => {
            if (!(field instanceof HTMLInputElement)
                || field.name === '_token'
                || field.name === 'action'
                || field.name === 'locale'
                || field.name === 'install_mode'
                || field.name === 'reinstall_confirm'
                || field.name === 'db_driver'
                || field.type === 'password') {
                return;
            }
            if (field.type === 'checkbox') {
                fields[field.name] = field.checked;
                return;
            }
            fields[field.name] = field.value;
        });

        const configuring = configurator.classList.contains('is-configuring');
        document.documentElement.classList.toggle('has-database-draft', configuring);

        try {
            storage.setItem(databaseDraftStorageKey, JSON.stringify({
                configuring,
                driver: selected.value,
                fields,
            }));
        } catch (_error) {
            // 草稿保存失败不应阻断数据库配置流程。
        }
        if (configuring) {
            scheduleDatabaseDraftSync(form);
        }
    }

    function restoreDatabaseDraft() {
        const form = document.querySelector('#database-form');
        const storage = getDatabaseDraftStorage();
        if (!(form instanceof HTMLFormElement) || !storage) {
            return false;
        }

        let draft = null;
        try {
            draft = JSON.parse(storage.getItem(databaseDraftStorageKey) || 'null');
        } catch (_error) {
            clearDatabaseDraft();
            return false;
        }

        if (!draft || draft.configuring !== true || typeof draft.driver !== 'string') {
            return false;
        }

        const driver = Array.from(form.querySelectorAll('input[name="db_driver"]'))
            .find((field) => field instanceof HTMLInputElement && field.value === draft.driver);
        if (!(driver instanceof HTMLInputElement) || driver.disabled) {
            clearDatabaseDraft();
            return false;
        }
        driver.checked = true;

        const fields = draft.fields && typeof draft.fields === 'object' ? draft.fields : {};
        form.querySelectorAll('input[name]').forEach((field) => {
            if (!(field instanceof HTMLInputElement) || field.type === 'password' || field.name === 'db_driver') {
                return;
            }
            if (field.type === 'checkbox' && field.name === 'redis_enabled') {
                field.checked = fields.redis_enabled === true;
                return;
            }
            if (typeof fields[field.name] === 'string') {
                field.value = fields[field.name];
            }
        });

        return true;
    }

    function markDatabaseTestStale() {
        const form = document.querySelector('#database-form');
        const result = document.querySelector('#database-result');
        const configurator = document.querySelector('[data-database-configurator]');
        const next = document.querySelector('#database-next');
        const mode = document.querySelector('#database-install-mode');
        const reinstallConfirm = document.querySelector('#database-reinstall-confirm');

        closeDatabaseTestModal();
        setDatabaseTestStatus('stale');
        if (mode instanceof HTMLInputElement) mode.value = 'fresh';
        if (reinstallConfirm instanceof HTMLInputElement) reinstallConfirm.value = '0';
        if (form instanceof HTMLFormElement) delete form.dataset.databaseProbe;
        if (configurator instanceof HTMLElement) delete configurator.dataset.databaseConflict;
        if (result instanceof HTMLElement) {
            result.hidden = true;
            result.className = 'connection-result';
            result.replaceChildren();
        }
        if (next instanceof HTMLButtonElement && configurator instanceof HTMLElement) {
            const hasDriver = document.querySelector('input[name="db_driver"]:checked') instanceof HTMLInputElement;
            next.disabled = !(configurator.classList.contains('is-configuring') && hasDriver);
        }
    }

    function setDatabaseTestStatus(state) {
        const status = document.querySelector('[data-database-test-status]');
        const icon = status?.querySelector('[data-database-test-status-icon]');
        const label = status?.querySelector('[data-database-test-status-label]');
        if (!(status instanceof HTMLElement)
            || !(icon instanceof HTMLElement)
            || !(label instanceof HTMLElement)) {
            return;
        }

        const messages = runtime.databaseTestStatus && typeof runtime.databaseTestStatus === 'object'
            ? runtime.databaseTestStatus
            : {};
        const states = {
            testing: { className: 'is-testing', icon: '…', label: messages.testing || 'Testing' },
            passed: { className: 'is-passed', icon: '✓', label: messages.passed || 'Passed' },
            failed: { className: 'is-failed', icon: '!', label: messages.failed || 'Not passed' },
        };
        const current = states[state];
        if (!current) {
            status.hidden = true;
            status.disabled = false;
            status.className = 'database-test-status';
            status.removeAttribute('data-state');
            status.removeAttribute('aria-label');
            status.setAttribute('aria-expanded', 'false');
            icon.textContent = '';
            label.textContent = '';
            return;
        }

        status.hidden = false;
        status.disabled = state === 'testing';
        status.className = `database-test-status ${current.className}`;
        status.dataset.state = state;
        status.setAttribute('aria-label', current.label);
        status.setAttribute('aria-expanded', 'false');
        icon.textContent = current.icon;
        label.textContent = current.label;
    }
    // ==================== 结束：数据库类型选择与配置切换 ====================

    // ==================== 开始：数据库 / Redis 字段级验证 ====================
    /**
     * Installer 的连接表单使用自己的字段级提示，禁止调用浏览器原生验证气泡 API。
     * 原因：浏览器原生“请填写此字段”气泡样式不统一，而且无法表达真实连接失败对应的字段。
     */
    function databaseValidationText(key, fallback) {
        const messages = runtime.databaseValidation;
        return messages && typeof messages === 'object' && typeof messages[key] === 'string'
            ? messages[key]
            : fallback;
    }

    function ensureConnectionFieldError(field) {
        const control = field.closest('.field-row__control');
        if (!(control instanceof HTMLElement)) {
            return null;
        }

        let error = control.querySelector(':scope > .field-row__connection-error');
        if (error instanceof HTMLElement) {
            return error;
        }

        error = document.createElement('small');
        error.className = 'field-row__connection-error';
        error.hidden = true;
        error.setAttribute('aria-live', 'polite');
        const hint = control.querySelector(':scope > small:not(.field-row__connection-error)');
        if (hint) {
            control.insertBefore(error, hint);
        } else {
            control.appendChild(error);
        }
        return error;
    }

    function setConnectionFieldError(field, message) {
        if (!(field instanceof HTMLInputElement)) {
            return;
        }
        const row = field.closest('.field-row');
        const error = ensureConnectionFieldError(field);
        row?.classList.add('has-connection-error');
        field.setAttribute('aria-invalid', 'true');
        if (error instanceof HTMLElement) {
            error.textContent = String(message || databaseValidationText('generic', '请检查此项填写是否正确。'));
            error.hidden = false;
        }
    }

    function clearConnectionFieldError(field) {
        if (!(field instanceof HTMLInputElement)) {
            return;
        }
        const row = field.closest('.field-row');
        const error = row?.querySelector('.field-row__connection-error');
        row?.classList.remove('has-connection-error');
        field.removeAttribute('aria-invalid');
        if (error instanceof HTMLElement) {
            error.hidden = true;
            error.textContent = '';
        }
    }

    function clearDatabaseFieldErrors(form) {
        form.querySelectorAll('input[name^="db_"], input[name^="redis_"]').forEach((field) => {
            if (field instanceof HTMLInputElement) {
                clearConnectionFieldError(field);
            }
        });
    }

    function focusConnectionField(field) {
        if (!(field instanceof HTMLInputElement)) {
            return;
        }
        field.focus({ preventScroll: true });
        const rect = field.getBoundingClientRect();
        const viewportTop = 90;
        const viewportBottom = window.innerHeight - 92;
        if (rect.top < viewportTop || rect.bottom > viewportBottom) {
            field.scrollIntoView({ block: 'center', behavior: 'auto' });
        }
    }

    function validateDatabaseTestFields(form) {
        clearDatabaseFieldErrors(form);
        const errors = [];
        const redisEnabled = form.querySelector('input[name="redis_enabled"]') instanceof HTMLInputElement
            && form.querySelector('input[name="redis_enabled"]').checked;

        const add = (name, message) => {
            const field = form.elements.namedItem(name);
            if (!(field instanceof HTMLInputElement) || field.disabled) {
                return;
            }
            setConnectionFieldError(field, message);
            errors.push(field);
        };

        const value = (name) => {
            const field = form.elements.namedItem(name);
            return field instanceof HTMLInputElement ? field.value.trim() : '';
        };

        if (value('db_host') === '') add('db_host', databaseValidationText('db_host_required', '请填写数据库地址。'));
        if (value('db_host') !== '' && !isValidDatabaseHost(value('db_host'))) {
            add('db_host', databaseValidationText('db_host_invalid', '数据库地址格式不正确，请填写合法的主机名或 IP 地址。'));
        }
        const dbPort = Number(value('db_port'));
        if (value('db_port') === '' || !Number.isInteger(dbPort) || dbPort < 1 || dbPort > 65535) {
            add('db_port', databaseValidationText('db_port_invalid', '数据库端口应为 1–65535。'));
        }
        if (value('db_name') === '') add('db_name', databaseValidationText('db_name_required', '请填写数据库名称。'));
        if (value('db_user') === '') add('db_user', databaseValidationText('db_user_required', '请填写数据库用户名。'));
        const prefix = value('db_prefix');
        if (prefix === '' || !/^[A-Za-z][A-Za-z0-9_]*$/.test(prefix)) {
            add('db_prefix', databaseValidationText('db_prefix_invalid', '表前缀需以字母开头，只能包含字母、数字和下划线。'));
        }

        if (redisEnabled) {
            if (value('redis_host') === '') add('redis_host', databaseValidationText('redis_host_required', '请填写 Redis 地址。'));
            const redisPort = Number(value('redis_port'));
            if (value('redis_port') === '' || !Number.isInteger(redisPort) || redisPort < 1 || redisPort > 65535) {
                add('redis_port', databaseValidationText('redis_port_invalid', 'Redis 端口应为 1–65535。'));
            }
            const redisDatabase = Number(value('redis_database'));
            if (value('redis_database') === '' || !Number.isInteger(redisDatabase) || redisDatabase < 0 || redisDatabase > 15) {
                add('redis_database', databaseValidationText('redis_database_invalid', 'Redis 数据库编号应为 0–15。'));
            }
        }

        if (errors.length > 0) {
            focusConnectionField(errors[0]);
            return false;
        }
        return true;
    }

    function isValidDatabaseHost(host) {
        if (host === '' || host.length > 255) {
            return false;
        }

        const hostname = host.endsWith('.') ? host.slice(0, -1) : host;
        if (/^\d+(?:\.\d+)+$/.test(hostname)) {
            if (host !== hostname) {
                return false;
            }
            const octets = hostname.split('.');
            return octets.length === 4 && octets.every((octet) => {
                const value = Number(octet);
                return octet !== '' && Number.isInteger(value) && value >= 0 && value <= 255;
            });
        }

        const ipv6 = host.startsWith('[') && host.endsWith(']')
            ? host.slice(1, -1)
            : host;
        if (ipv6.includes(':')) {
            try {
                new URL(`http://[${ipv6}]/`);
                return true;
            } catch {
                return false;
            }
        }

        if (hostname === '') {
            return false;
        }

        return hostname.split('.').every((label) => label.length <= 63
            && /^[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?$/.test(label));
    }

    function applyServerConnectionFieldErrors(form, fieldErrors) {
        if (!fieldErrors || typeof fieldErrors !== 'object') {
            return null;
        }
        let first = null;
        Object.entries(fieldErrors).forEach(([name, message]) => {
            const field = form.elements.namedItem(name);
            if (!(field instanceof HTMLInputElement) || typeof message !== 'string' || message === '') {
                return;
            }
            setConnectionFieldError(field, message);
            if (first === null) {
                first = field;
            }
        });
        if (first instanceof HTMLInputElement) {
            focusConnectionField(first);
        }
        return first;
    }
    // ==================== 结束：数据库 / Redis 字段级验证 ====================

    // ==================== 开始：数据库真实连接测试 ====================
    document.addEventListener('click', (event) => {
        const testButton = event.target instanceof Element
            ? event.target.closest('#database-test')
            : null;

        if (!(testButton instanceof HTMLButtonElement)) {
            return;
        }

        const installForm = document.querySelector('#database-form');
        const result = document.querySelector('#database-result');
        if (!(installForm instanceof HTMLFormElement) || !(result instanceof HTMLElement)) {
            return;
        }

        void testDatabase(installForm, testButton, result);
    });

    async function testDatabase(installForm, testButton, result) {
        if (!validateDatabaseTestFields(installForm)) {
            setDatabaseTestStatus('failed');
            renderConnectionResult(
                result,
                'error',
                databaseValidationText('local_summary', '请先修正标记出的数据库或 Redis 信息，再重新测试连接。')
            );
            return;
        }

        setButtonLoading(testButton, true, runtime.testing || '正在测试…');
        markDatabaseTestStale();
        setDatabaseTestStatus('testing');
        clearDatabaseFieldErrors(installForm);
        renderConnectionResult(result, 'pending', runtime.testing || '正在连接数据库…');

        try {
            const payload = new FormData(installForm);
            payload.set('action', 'test_database');

            const response = await fetch(
                installerUrl(4).toString(),
                {
                    method: 'POST',
                    body: payload,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                }
            );

            const data = await response.json();
            if (!response.ok || !data.ok) {
                setDatabaseTestStatus('failed');
                applyServerConnectionFieldErrors(installForm, data.fieldErrors || {});
                renderConnectionResult(
                    result,
                    'error',
                    data.message || runtime.networkError || '数据库测试失败。'
                );
                return;
            }

            clearDatabaseFieldErrors(installForm);
            setDatabaseTestStatus(data.safe ? 'passed' : 'failed');
            renderConnectionDetails(result, data);
        } catch (error) {
            // 网络 / 非 JSON 错误保持结果可见；禁止在显示错误后再次 markDatabaseTestStale() 把提示清空。
            setDatabaseTestStatus('failed');
            renderConnectionResult(
                result,
                'error',
                error instanceof Error ? error.message : (runtime.networkError || '数据库测试失败。')
            );
        } finally {
            if (document.contains(testButton)) {
                setButtonLoading(testButton, false, runtime.testAgain || '重新测试');
            }
        }
    }
    document.addEventListener('change', (event) => {
        const checkbox = event.target instanceof HTMLInputElement
            ? event.target.closest('[data-reinstall-confirm-checkbox]')
            : null;
        if (!(checkbox instanceof HTMLInputElement)) return;
        const button = document.querySelector('[data-database-mode="reinstall"]');
        if (button instanceof HTMLButtonElement) button.disabled = !checkbox.checked;
    });

    document.addEventListener('click', (event) => {
        const button = event.target instanceof Element
            ? event.target.closest('[data-database-mode]')
            : null;
        if (!(button instanceof HTMLButtonElement)) return;

        const form = document.querySelector('#database-form');
        const mode = document.querySelector('#database-install-mode');
        const reinstallConfirm = document.querySelector('#database-reinstall-confirm');
        if (!(form instanceof HTMLFormElement) || !(mode instanceof HTMLInputElement) || !(reinstallConfirm instanceof HTMLInputElement)) return;

        const requestedMode = String(button.dataset.databaseMode || '');
        if (!['recover', 'reinstall'].includes(requestedMode)) return;
        if (requestedMode === 'reinstall') {
            const checkbox = document.querySelector('[data-reinstall-confirm-checkbox]');
            if (!(checkbox instanceof HTMLInputElement) || !checkbox.checked) return;
            reinstallConfirm.value = '1';
        } else {
            reinstallConfirm.value = '0';
        }
        mode.value = requestedMode;
        form.requestSubmit();
    });

    // ==================== 结束：数据库真实连接测试 ====================

    // ==================== 开始：数据库检测详情弹窗 ====================
    function closeDatabaseTestModal(restoreFocus = false) {
        const modal = document.querySelector('#database-test-modal');
        const trigger = document.querySelector('[data-database-test-status]');
        if (!(modal instanceof HTMLElement)) {
            return;
        }

        modal.classList.remove('is-visible');
        modal.classList.remove('is-passed', 'is-failed');
        modal.setAttribute('aria-hidden', 'true');
        if (trigger instanceof HTMLElement) {
            trigger.setAttribute('aria-expanded', 'false');
        }
        document.body.classList.remove('has-install-modal');
        window.setTimeout(() => {
            if (!modal.classList.contains('is-visible')) {
                modal.hidden = true;
            }
        }, 180);

        if (restoreFocus
            && trigger instanceof HTMLButtonElement
            && !trigger.hidden
            && !trigger.disabled) {
            trigger.focus();
        }
    }

    function initDatabaseTestModal() {
        const modal = document.querySelector('#database-test-modal');
        const trigger = document.querySelector('[data-database-test-status]');
        const icon = modal?.querySelector('[data-database-modal-icon]');
        if (!(modal instanceof HTMLElement)
            || !(trigger instanceof HTMLButtonElement)
            || !(icon instanceof HTMLElement)) {
            return;
        }

        const syncModalState = () => {
            const state = trigger.dataset.state || '';
            const passed = state === 'passed';
            modal.classList.toggle('is-passed', passed);
            modal.classList.toggle('is-failed', state === 'failed');
            icon.textContent = passed ? '✓' : '!';
        };

        const openModal = () => {
            if (trigger.hidden || trigger.disabled || !trigger.dataset.state) {
                return;
            }

            syncModalState();
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            trigger.setAttribute('aria-expanded', 'true');
            document.body.classList.add('has-install-modal');
            window.requestAnimationFrame(() => modal.classList.add('is-visible'));
            window.setTimeout(() => modal.querySelector('button[data-database-modal-close]')?.focus(), 40);
        };

        trigger.addEventListener('click', openModal);
        modal.querySelectorAll('[data-database-modal-close]').forEach((node) => {
            node.addEventListener('click', () => closeDatabaseTestModal(true));
        });
        modal.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-visible')) {
                closeDatabaseTestModal(true);
                return;
            }
            if (event.key !== 'Tab' || !modal.classList.contains('is-visible')) {
                return;
            }

            const focusable = Array.from(modal.querySelectorAll('button:not([disabled])'))
                .filter((node) => node instanceof HTMLButtonElement && !node.hidden);
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }
    // ==================== 结束：数据库检测详情弹窗 ====================

    // ==================== 开始：安装二次确认弹窗 ====================
    function initReviewModal() {
        const modal = document.querySelector('#install-confirm-modal');
        const open = document.querySelector('#open-install-confirm');
        if (!(modal instanceof HTMLElement) || !(open instanceof HTMLButtonElement)) {
            return;
        }

        const closeModal = () => {
            modal.classList.remove('is-visible');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('has-install-modal');
            window.setTimeout(() => {
                if (!modal.classList.contains('is-visible')) modal.hidden = true;
            }, 180);
        };

        const openModal = () => {
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('has-install-modal');
            window.requestAnimationFrame(() => modal.classList.add('is-visible'));
            // 二次确认默认聚焦“返回检查”，避免用户按 Enter 时误触正式安装。
            window.setTimeout(() => modal.querySelector('[data-modal-close]')?.focus(), 40);
        };

        open.addEventListener('click', openModal);
        modal.querySelectorAll('[data-modal-close]').forEach((node) => node.addEventListener('click', closeModal));
        modal.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-visible')) {
                closeModal();
                open.focus();
                return;
            }
            if (event.key !== 'Tab' || !modal.classList.contains('is-visible')) {
                return;
            }

            const focusable = Array.from(modal.querySelectorAll('button:not([disabled])'))
                .filter((node) => node instanceof HTMLButtonElement && !node.hidden);
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }
    // ==================== 结束：安装二次确认弹窗 ====================

    // ==================== 开始：正式安装事务与完成页 ====================
    function initDeleteModal() {
        const modal = document.querySelector('#delete-install-modal');
        const open = document.querySelector('#delete-installer');
        const confirm = document.querySelector('#confirm-delete-installer');
        if (!(modal instanceof HTMLElement)
            || !(open instanceof HTMLButtonElement)
            || !(confirm instanceof HTMLButtonElement)) {
            return;
        }

        const closeModal = (restoreFocus = true) => {
            modal.classList.remove('is-visible');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('has-install-modal');
            window.setTimeout(() => {
                if (!modal.classList.contains('is-visible')) modal.hidden = true;
            }, 180);
            if (restoreFocus) open.focus();
        };

        const openModal = () => {
            if (open.disabled) return;
            modal.hidden = false;
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('has-install-modal');
            window.requestAnimationFrame(() => modal.classList.add('is-visible'));
            window.setTimeout(() => modal.querySelector('button[data-delete-modal-close]')?.focus(), 40);
        };

        const cleanupInstaller = () => {
            open.disabled = true;
            confirm.disabled = true;
            closeModal(false);

            const status = document.querySelector('#installer-cleanup-status');
            const payload = new FormData();
            payload.set('_token', String(runtime.csrfToken || ''));
            const cleanupBridgeUrl = runtime.installCleanupBridgeUrl || '/index.php?__aq_install=cleanup';

            void fetchInstallerAction('cleanup', '/install/cleanup', cleanupBridgeUrl, {
                method: 'POST',
                body: payload,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'AqTideInstaller', 'Accept': 'application/json' },
            }).then(async (response) => {
                const data = await response.json().catch(() => ({}));
                if (!response.ok || !data.ok) {
                    throw new Error(data.message || runtime.cleanupFailed || '删除失败，请在服务器手动删除 install/。');
                }
                if (status instanceof HTMLElement) {
                    status.hidden = false;
                    status.textContent = data.message || runtime.cleanupSuccess || 'install/ 已安全删除。';
                }
                open.textContent = 'install/ 已删除';
                window.setTimeout(() => window.location.assign('/'), 450);
            }).catch((error) => {
                open.disabled = false;
                confirm.disabled = false;
                if (status instanceof HTMLElement) {
                    status.hidden = false;
                    status.textContent = error instanceof Error
                        ? error.message
                        : (runtime.cleanupFailed || '删除失败，请在服务器手动删除 install/。');
                }
            });
        };

        open.addEventListener('click', openModal);
        confirm.addEventListener('click', cleanupInstaller);
        modal.querySelectorAll('[data-delete-modal-close]').forEach((node) => node.addEventListener('click', () => closeModal()));
        modal.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && modal.classList.contains('is-visible')) {
                closeModal();
                return;
            }
            if (event.key !== 'Tab' || !modal.classList.contains('is-visible')) return;

            const focusable = Array.from(modal.querySelectorAll('button:not([disabled])'))
                .filter((node) => node instanceof HTMLButtonElement && !node.hidden);
            if (focusable.length === 0) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        });
    }

    function resetTransactionProgressAnimation(value = 1) {
        if (navigation.transactionFrame !== null) {
            window.cancelAnimationFrame(navigation.transactionFrame);
        }
        if (navigation.transactionTaskTimer !== null) {
            window.clearTimeout(navigation.transactionTaskTimer);
        }
        if (navigation.transactionTableBadgeTimer !== null) {
            window.clearTimeout(navigation.transactionTableBadgeTimer);
        }
        navigation.transactionFrame = null;
        navigation.transactionDisplayed = Math.max(1, Math.min(100, Number(value) || 1));
        navigation.transactionTarget = navigation.transactionDisplayed;
        navigation.transactionLastTime = 0;
        navigation.transactionState = 'running';
        navigation.transactionCompletion = null;
        navigation.transactionTaskSeen = new Set();
        navigation.transactionTaskQueue = [];
        navigation.transactionRenderedTasks = [];
        navigation.transactionTaskTimer = null;
        navigation.transactionTableBadgeTimer = null;

        const list = document.querySelector('[data-transaction-tasks]');
        if (list instanceof HTMLOListElement) {
            list.replaceChildren();
        }
        updateTransactionTaskCount();
        hideTransactionTableBadge();
    }

    function setTransactionProgress(percent, message = '', state = 'running') {
        const progress = document.querySelector('[data-transaction-progress]');
        if (!(progress instanceof HTMLElement)) {
            return;
        }

        const value = Math.max(1, Math.min(100, Math.round(Number(percent) || 1)));
        const current = Math.max(1, Math.min(100, Number(navigation.transactionTarget || 1)));
        // 服务端仍是进度真相来源：动画只能补间到最近一个真实任务节点，绝不越过服务端目标。
        const next = Math.max(current, value);
        navigation.transactionTarget = next;
        navigation.transactionState = state;
        progress.dataset.progressTarget = String(next);
        progress.classList.toggle('is-error', state === 'error');
        progress.classList.toggle('is-running', state === 'running' || (state === 'complete' && navigation.transactionDisplayed < 100));

        const status = document.querySelector('#install-transaction-status');
        if (status instanceof HTMLElement && message !== '') {
            status.textContent = message;
        }

        const topStatus = document.querySelector('[data-install-progress] [data-progress-status]');
        if (topStatus instanceof HTMLElement && message !== '') {
            topStatus.textContent = message;
        }

        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
            navigation.transactionDisplayed = next;
            renderTransactionProgress(progress, next);
            settleTransactionProgress(progress);
            return;
        }

        ensureTransactionProgressAnimation();
    }

    function ensureTransactionProgressAnimation() {
        if (navigation.transactionFrame !== null) {
            return;
        }
        navigation.transactionLastTime = 0;
        navigation.transactionFrame = window.requestAnimationFrame(animateTransactionProgress);
    }

    function animateTransactionProgress(timestamp) {
        navigation.transactionFrame = null;
        const progress = document.querySelector('[data-transaction-progress]');
        if (!(progress instanceof HTMLElement)) {
            return;
        }

        if (navigation.transactionLastTime === 0) {
            navigation.transactionLastTime = timestamp;
        }
        const elapsed = Math.min(64, Math.max(0, timestamp - navigation.transactionLastTime));
        navigation.transactionLastTime = timestamp;

        const target = Math.max(1, Math.min(100, navigation.transactionTarget));
        let displayed = Math.max(1, Math.min(100, navigation.transactionDisplayed));
        if (displayed < target) {
            // 整体节奏随真实百分比逐渐提速：前段更稳，后段更快；rAF 只在需要补间时运行。
            const ratio = displayed / 100;
            const speedPerSecond = 5 + 24 * Math.pow(ratio, 1.4);
            displayed = Math.min(target, displayed + speedPerSecond * (elapsed / 1000));
            if (target - displayed < 0.015) {
                displayed = target;
            }
            navigation.transactionDisplayed = displayed;
            renderTransactionProgress(progress, displayed);
        }

        if (navigation.transactionDisplayed + 0.0001 < target) {
            navigation.transactionFrame = window.requestAnimationFrame(animateTransactionProgress);
            return;
        }

        navigation.transactionLastTime = 0;
        settleTransactionProgress(progress);
    }

    function renderTransactionProgress(progress, displayed) {
        if (!(progress instanceof HTMLElement)) {
            return;
        }
        const bounded = Math.max(1, Math.min(100, Number(displayed) || 1));
        const percentInteger = bounded >= 99.999 ? 100 : Math.max(1, Math.floor(bounded));
        progress.dataset.progress = String(bounded);
        progress.style.setProperty('--aq-transaction-progress', `${bounded}%`);
        progress.setAttribute('aria-valuenow', String(percentInteger));

        const percentNode = document.querySelector('[data-transaction-percent]');
        if (percentNode instanceof HTMLElement) {
            percentNode.textContent = `${percentInteger}%`;
        }

        // 顶部轨道只表达“已进入正式安装阶段”，不再跟随事务百分比移动。
        // 真实 1%-100% 动态进度只由 transaction-progress 展示，避免顶部轨道在刷新或轮询时闪动。
    }

    function settleTransactionProgress(progress) {
        const complete = navigation.transactionState === 'complete'
            && navigation.transactionDisplayed >= 99.999;
        progress.classList.toggle('is-complete', complete);
        progress.classList.toggle('is-running', navigation.transactionState === 'running'
            || (navigation.transactionState === 'complete' && !complete));

        const activityStillReplaying = navigation.transactionTaskQueue.length > 0
            || navigation.transactionTaskTimer !== null;
        if (!complete || !navigation.transactionCompletion || activityStillReplaying) {
            return;
        }

        const completion = navigation.transactionCompletion;
        navigation.transactionCompletion = null;
        // 最后一条真实任务也必须让用户看到完成反馈，再切换到完成页。
        window.setTimeout(() => {
            completion.transaction.hidden = true;
            completion.finish.hidden = false;
            window.requestAnimationFrame(() => completion.finish.classList.add('is-visible'));
        }, 620);
    }

    /**
     * 接收服务器真实任务列表，但不再整批 replaceChildren() 一次性铺满。
     * 即使 PHP 在一次 600ms 轮询间隔内完成多张表，也把已经确认成功的事件按 sequence
     * 排队逐条显现；这是“真实事件回放”，不是前端伪造数据库进度。
     */
    function renderTransactionTasks(tasks) {
        if (!Array.isArray(tasks)) {
            return;
        }

        const normalized = tasks
            .filter((task) => task && typeof task === 'object')
            .sort((left, right) => Number(left.sequence || 0) - Number(right.sequence || 0));

        normalized.forEach((task) => {
            const sequence = Number(task.sequence || 0);
            const key = sequence > 0
                ? `sequence:${sequence}`
                : `fallback:${String(task.kind || '')}:${String(task.percent || '')}:${String(task.table || '')}:${String(task.message || '')}`;
            if (navigation.transactionTaskSeen.has(key)) {
                return;
            }
            navigation.transactionTaskSeen.add(key);
            navigation.transactionTaskQueue.push(task);
        });

        updateTransactionTaskCount();
        drainTransactionTaskQueue();
    }

    function drainTransactionTaskQueue() {
        if (navigation.transactionTaskTimer !== null) {
            return;
        }

        const task = navigation.transactionTaskQueue.shift();
        if (!task) {
            updateTransactionTaskCount();
            const progress = document.querySelector('[data-transaction-progress]');
            if (progress instanceof HTMLElement) {
                settleTransactionProgress(progress);
            }
            return;
        }

        appendTransactionTask(task);
        const delay = String(task.kind || '') === 'table' ? 180 : 95;
        navigation.transactionTaskTimer = window.setTimeout(() => {
            navigation.transactionTaskTimer = null;
            drainTransactionTaskQueue();
        }, window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 20 : delay);
    }

    function appendTransactionTask(task) {
        const list = document.querySelector('[data-transaction-tasks]');
        if (!(list instanceof HTMLOListElement)) {
            return;
        }

        const item = document.createElement('li');
        item.className = 'transaction-activity__item is-entering';
        item.dataset.kind = String(task.kind || 'task');
        item.dataset.status = String(task.status || (String(task.kind || '') === 'table' ? 'success' : 'running'));

        const marker = document.createElement('span');
        marker.className = 'transaction-activity__marker';
        if (String(task.kind || '') === 'table' || String(task.status || '') === 'success') {
            marker.classList.add('is-success');
            marker.textContent = '✓';
        } else {
            marker.textContent = Number.isFinite(Number(task.percent))
                ? `${Math.max(1, Math.min(100, Number(task.percent)))}%`
                : '•';
        }

        const copy = document.createElement('span');
        copy.className = 'transaction-activity__copy';
        const title = document.createElement('strong');
        title.textContent = String(task.message || runtime.installing || '正在执行安装事务…');
        copy.appendChild(title);

        if (String(task.kind || '') === 'table' && task.table) {
            const tableDetail = document.createElement('small');
            tableDetail.className = 'transaction-activity__table-success';
            const suffix = task.detail ? ` · ${String(task.detail)}` : '';
            tableDetail.textContent = `${runtime.installActivityTableSuccess || '数据表创建成功'}${suffix}`;
            copy.appendChild(tableDetail);
        } else if (task.detail) {
            const detail = document.createElement('small');
            detail.textContent = String(task.detail);
            copy.appendChild(detail);
        }

        // 兼容旧进度文件，但 0.1.35 正式建表过程不再把多张表塞进同一条任务。
        if (Array.isArray(task.tables) && task.tables.length > 0 && String(task.kind || '') !== 'table') {
            const tables = task.tables.map((name) => String(name)).filter(Boolean);
            if (tables.length > 0) {
                const detail = document.createElement('small');
                detail.textContent = `${runtime.installActivityTables || '数据表'}：${tables.join('、')}`;
                copy.appendChild(detail);
            }
        }

        item.append(marker, copy);
        list.appendChild(item);
        navigation.transactionRenderedTasks.push(task);
        updateTransactionTaskCount();

        if (String(task.kind || '') === 'table' && task.table) {
            showTransactionTableBadge(String(task.table));
        }

        window.requestAnimationFrame(() => item.classList.remove('is-entering'));
        list.scrollTo({
            top: list.scrollHeight,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
        });
    }

    function updateTransactionTaskCount() {
        const count = document.querySelector('[data-transaction-task-count]');
        if (!(count instanceof HTMLElement)) {
            return;
        }
        const rendered = navigation.transactionRenderedTasks.length;
        const known = navigation.transactionTaskSeen.size;
        count.textContent = rendered < known
            ? `${rendered}/${known} ${runtime.installActivityUnit || '项'}`
            : `${rendered} ${runtime.installActivityUnit || '项'}`;
    }

    function showTransactionTableBadge(table) {
        const badge = document.querySelector('[data-transaction-table-badge]');
        const name = badge?.querySelector('[data-transaction-table-name]');
        const progress = document.querySelector('[data-transaction-progress]');
        if (!(badge instanceof HTMLElement) || !(name instanceof HTMLElement)) {
            return;
        }

        if (navigation.transactionTableBadgeTimer !== null) {
            window.clearTimeout(navigation.transactionTableBadgeTimer);
        }
        badge.hidden = false;
        name.textContent = `${table} · ${runtime.installActivityTableSuccess || '创建成功'}`;
        badge.classList.remove('is-visible');
        progress?.classList.remove('has-table-success');

        window.requestAnimationFrame(() => {
            badge.classList.add('is-visible');
            progress?.classList.add('has-table-success');
        });

        navigation.transactionTableBadgeTimer = window.setTimeout(() => {
            badge.classList.remove('is-visible');
            progress?.classList.remove('has-table-success');
            navigation.transactionTableBadgeTimer = null;
            window.setTimeout(() => {
                if (!badge.classList.contains('is-visible')) {
                    badge.hidden = true;
                }
            }, 180);
        }, 1050);
    }

    function hideTransactionTableBadge() {
        const badge = document.querySelector('[data-transaction-table-badge]');
        const progress = document.querySelector('[data-transaction-progress]');
        if (badge instanceof HTMLElement) {
            badge.classList.remove('is-visible');
            badge.hidden = true;
        }
        progress?.classList.remove('has-table-success');
    }

    function finishFinalInstall(transaction, finish, data) {
        if (transaction.dataset.finished === '1') {
            return;
        }
        transaction.dataset.finished = '1';
        if (Array.isArray(data.tasks)) renderTransactionTasks(data.tasks);
        runtime.csrfToken = data.csrf || runtime.csrfToken;
        const completionMessage = data.message || runtime.installComplete || 'AqTide 安装完成。';
        const adminLink = finish.querySelector('[data-installation-admin]');
        if (adminLink instanceof HTMLAnchorElement
            && typeof data.admin === 'string'
            && /^\/[a-z][a-z0-9-]{1,63}$/.test(data.admin)) {
            adminLink.href = data.admin;
        }
        const topProgress = document.querySelector('[data-install-progress]');
        if (topProgress instanceof HTMLElement) {
            applyInstallProgress(topProgress, 100, completionMessage, true);
        }
        navigation.transactionCompletion = { transaction, finish };
        setTransactionProgress(100, completionMessage, 'complete');
    }

    function applyPolledInstallState(data, transaction, finish) {
        if (!data || typeof data !== 'object') {
            return false;
        }

        if (Array.isArray(data.tasks)) renderTransactionTasks(data.tasks);

        if (data.type === 'complete' && data.ok) {
            finishFinalInstall(transaction, finish, data);
            return true;
        }

        if (data.type === 'error' || data.ok === false) {
            setTransactionProgress(Number(data.percent || 1), String(data.message || runtime.networkError || '安装失败。'), 'error');
            transaction.classList.add('is-error');
            return true;
        }

        setTransactionProgress(
            Number(data.percent || 1),
            String(data.message || runtime.installing || '正在执行安装事务…'),
            'running'
        );
        return false;
    }

    /**
     * 关键安装动作的双路径请求。
     *
     * 正常环境继续走 /install/* 无扩展名路由；只有服务器明确返回 404/405 时，
     * 才退回真实存在的 public/index.php 白名单桥接。桥接一旦成功，同类后续请求
     * 直接使用桥接地址，避免每 600ms 轮询都先制造一次 404。
     */
    async function fetchInstallerAction(kind, primaryUrl, bridgeUrl, options) {
        const bridgeState = navigation.installerBridge;
        const useBridge = bridgeState[kind] === true;
        let response = await fetch(useBridge ? bridgeUrl : primaryUrl, options);

        if (!useBridge && (response.status === 404 || response.status === 405)) {
            try {
                await response.body?.cancel();
            } catch (_) {
                // 404/405 响应体无需继续读取；取消失败不影响桥接重试。
            }
            response = await fetch(bridgeUrl, options);
            if (response.status !== 404 && response.status !== 405) {
                bridgeState[kind] = true;
            }
        }

        return response;
    }

    async function fetchInstallProgress(token, signal) {
        const url = new URL(runtime.installProgressUrl || '/install/progress', window.location.origin);
        url.searchParams.set('_', String(Date.now()));

        const bridgeUrl = runtime.installProgressBridgeUrl || '/index.php?__aq_install=progress';
        const response = await fetchInstallerAction('progress', url.toString(), bridgeUrl, {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            signal,
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'AqTideInstaller',
                'X-AqTide-Install-Transaction': token,
            },
        });
        const data = await response.json().catch(() => ({}));
        if (!response.ok) {
            throw new Error(data.message || runtime.networkError || `进度查询失败（HTTP ${response.status}）。`);
        }
        return data;
    }

    function initFinalInstall() {
        const form = document.querySelector('#final-install-form');
        const transaction = document.querySelector('#install-transaction');
        const finish = document.querySelector('#installation-finish');
        if (!(form instanceof HTMLFormElement) || !(transaction instanceof HTMLElement) || !(finish instanceof HTMLElement)) {
            return;
        }
        if (navigation.finalInstallStarted) {
            return;
        }

        const tokenInput = form.querySelector('input[name="transaction_token"]');
        const transactionToken = tokenInput instanceof HTMLInputElement ? tokenInput.value.trim() : '';
        if (!/^[a-f0-9]{48}$/i.test(transactionToken)) {
            setTransactionProgress(1, '安装事务令牌无效，请返回复核页重新确认。', 'error');
            transaction.classList.add('is-error');
            return;
        }

        navigation.finalInstallStarted = true;
        transaction.dataset.finished = '0';
        resetTransactionProgressAnimation(1);
        renderTransactionProgress(document.querySelector('[data-transaction-progress]'), 1);
        setTransactionProgress(1, runtime.installing || '正在启动安装事务…', 'running');

        const payload = new FormData(form);
        const postController = new AbortController();
        const pollController = new AbortController();
        const watchdog = window.setTimeout(() => {
            postController.abort();
            pollController.abort();
            if (transaction.dataset.finished !== '1') {
                const current = Number(document.querySelector('[data-transaction-progress]')?.dataset.progress || 1);
                setTransactionProgress(
                    current,
                    runtime.installTimeout || '安装等待超时。请先检查首页、数据库和服务器 PHP 错误日志，不要立即重复安装。',
                    'error'
                );
                transaction.classList.add('is-error');
                navigation.finalInstallStarted = false;
            }
        }, 300000);

        let stopped = false;
        let postSettled = false;
        let postFailedMessage = '';
        let pollFailures = 0;

        const stop = () => {
            if (stopped) return;
            stopped = true;
            window.clearTimeout(watchdog);
            postController.abort();
            pollController.abort();
        };

        const poll = async () => {
            while (!stopped && transaction.dataset.finished !== '1') {
                try {
                    const data = await fetchInstallProgress(transactionToken, pollController.signal);
                    pollFailures = 0;
                    if (applyPolledInstallState(data, transaction, finish)) {
                        stop();
                        return;
                    }
                } catch (error) {
                    if (pollController.signal.aborted || stopped) {
                        return;
                    }
                    pollFailures += 1;
                    // 安装 POST 仍在执行时，短暂的轮询失败只重试；避免一次网络抖动误判整个安装失败。
                    if (pollFailures >= 8 && postSettled && postFailedMessage !== '') {
                        const current = Number(document.querySelector('[data-transaction-progress]')?.dataset.progress || 1);
                        setTransactionProgress(current, postFailedMessage, 'error');
                        transaction.classList.add('is-error');
                        navigation.finalInstallStarted = false;
                        stop();
                        return;
                    }
                }

                await new Promise((resolve) => window.setTimeout(resolve, 600));
            }
        };

        void poll();

        const setupUrl = form.getAttribute('action') || '/install/setup';
        const setupBridgeUrl = runtime.installSetupBridgeUrl || '/index.php?__aq_install=setup';
        void fetchInstallerAction('setup', setupUrl, setupBridgeUrl, {
            method: 'POST',
            body: payload,
            credentials: 'same-origin',
            signal: postController.signal,
            headers: {
                'X-Requested-With': 'AqTideInstaller',
                'Accept': 'application/json',
            },
        }).then(async (response) => {
            const responseText = await response.text().catch(() => '');
            let data = {};
            try {
                data = responseText ? JSON.parse(responseText) : {};
            } catch (_) {
                data = {};
            }
            postSettled = true;

            if (!response.ok || !data.ok) {
                const serverText = responseText.replace(/<[^>]+>/g, ' ').replace(/\s+/g, ' ').trim().slice(0, 240);
                postFailedMessage = data.message
                    || (serverText ? `安装接口返回 HTTP ${response.status}：${serverText}` : '')
                    || runtime.networkError
                    || `安装请求失败（HTTP ${response.status}）。`;
                // 服务端通常已经把更精确的错误写入私有进度文件；给轮询一个短窗口先取真实状态。
                window.setTimeout(() => {
                    if (!stopped && transaction.dataset.finished !== '1' && postFailedMessage !== '') {
                        const current = Number(document.querySelector('[data-transaction-progress]')?.dataset.progress || 1);
                        setTransactionProgress(current, postFailedMessage, 'error');
                        transaction.classList.add('is-error');
                        navigation.finalInstallStarted = false;
                        stop();
                    }
                }, 1800);
                return;
            }

            finishFinalInstall(transaction, finish, data);
            stop();
        }).catch((error) => {
            postSettled = true;
            if (postController.signal.aborted && stopped) {
                return;
            }
            postFailedMessage = error instanceof Error
                ? error.message
                : (runtime.networkError || '安装请求连接已中断，正在继续读取服务器进度…');
            // 不立即判死：OpenResty/FastCGI 即使断开主请求，PHP 可能仍在执行。
            // 独立进度轮询会继续给出真实完成态或服务器错误。
        });
    }

    // ==================== 结束：正式安装事务与完成页 ====================

    // ==================== 开始：无感导航状态提示 ====================
    function showNavigationError(message) {
        let notice = document.querySelector('#installer-navigation-notice');
        if (!(notice instanceof HTMLElement)) {
            notice = document.createElement('div');
            notice.id = 'installer-navigation-notice';
            notice.className = 'installer-navigation-notice';
            notice.setAttribute('role', 'status');
            document.body.appendChild(notice);
        }

        notice.textContent = message;
        notice.classList.add('is-visible');
        window.setTimeout(() => notice?.classList.remove('is-visible'), 2400);
    }
    // ==================== 结束：无感导航状态提示 ====================

    /**
     * 设置按钮进行中状态。
     */
    function setButtonLoading(button, loading, label) {
        button.classList.toggle('is-loading', loading);
        button.disabled = loading;

        const labelNode = button.querySelector('.button__label');
        if (labelNode) {
            labelNode.textContent = label;
        }
    }

    /**
     * 输出连接状态文本。
     */
    function renderConnectionResult(container, state, message) {
        container.hidden = false;
        container.className = 'connection-result';
        const stateClass = state === 'error'
            ? 'is-error'
            : (state === 'warning'
                ? 'is-warning'
                : (state === 'success' ? 'is-success' : 'is-pending'));
        container.classList.add(stateClass);
        container.replaceChildren();

        const strong = document.createElement('strong');
        strong.textContent = message;
        container.appendChild(strong);
    }

    /**
     * 输出真实数据库探测详情。
     */
    function renderConnectionDetails(container, data) {
        const state = data.safe ? 'success' : 'warning';
        renderConnectionResult(container, state, data.message || '数据库连接成功。');

        const details = data.details && typeof data.details === 'object' ? data.details : null;
        if (!details) return;

        const form = document.querySelector('#database-form');
        const configurator = document.querySelector('[data-database-configurator]');
        const next = document.querySelector('#database-next');
        if (form instanceof HTMLFormElement) form.dataset.databaseProbe = data.safe ? 'safe' : 'conflict';
        if (configurator instanceof HTMLElement) {
            if (data.safe) delete configurator.dataset.databaseConflict;
            else configurator.dataset.databaseConflict = '1';
        }
        if (next instanceof HTMLButtonElement) next.disabled = !data.safe;

        const list = document.createElement('dl');
        const items = [
            [runtime.dbDetailDriver || '数据库类型', details.driver || ''],
            [runtime.dbDetailServer || '服务器版本', details.server],
            [runtime.dbDetailDatabase || '数据库', details.database],
            [runtime.dbDetailCharset || '字符集', details.charset],
            [runtime.dbDetailCollation || '排序规则', details.collation],
            [runtime.dbDetailExistingCount || '同前缀表', `${Number(details.existingCount || 0)} ${runtime.dbTablesUnit || '张'}`],
        ];

        const installation = details.installation && typeof details.installation === 'object'
            ? details.installation
            : null;
        if (installation?.detected && installation.version) {
            items.push([runtime.dbDetailVersion || '现有版本', installation.version]);
        }
        if (details.redis) {
            items.push(['Redis', `${details.redis.server || 'Redis'} / DB ${details.redis.database ?? 0}`]);
        }

        items.forEach(([name, value]) => {
            const term = document.createElement('dt');
            const description = document.createElement('dd');
            term.textContent = String(name);
            description.textContent = String(value || '-');
            list.append(term, description);
        });
        container.appendChild(list);

        if (!installation?.detected) {
            if (!data.safe) {
                const hint = document.createElement('p');
                hint.className = 'connection-result__hint';
                hint.textContent = installation?.partialCanReset
                    ? (runtime.dbPartialHint || '检测到未完成的 AqTide 安装，可以确认清理后重新安装。')
                    : (runtime.dbUnknownHint || '未识别为 AqTide 的同前缀数据不会提供清空操作。');
                container.appendChild(hint);
            }
            if (!installation?.partialCanReset) {
                return;
            }
        }

        const actions = document.createElement('div');
        actions.className = 'database-existing-actions';

        if (installation.canRecover) {
            const recover = document.createElement('button');
            recover.type = 'button';
            recover.className = 'button button--secondary button--small';
            recover.dataset.databaseMode = 'recover';
            recover.textContent = runtime.dbRecoverAction || '升级 / 恢复现有站点';
            const recoverHint = document.createElement('small');
            recoverHint.className = 'database-existing-actions__hint';
            recoverHint.textContent = runtime.dbRecoverHint || '保留现有数据，只执行缺失迁移并重建本机配置。';
            actions.append(recover, recoverHint);
        }

        if (installation.canReinstall || installation.partialCanReset) {
            const destructive = document.createElement('div');
            destructive.className = 'database-reinstall-confirm';
            const label = document.createElement('label');
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.dataset.reinstallConfirmCheckbox = '1';
            const text = document.createElement('span');
            text.textContent = runtime.dbReinstallConfirm || '我确认重新安装会清空现有 AqTide 数据。';
            label.append(checkbox, text);
            const reinstall = document.createElement('button');
            reinstall.type = 'button';
            reinstall.className = 'button button--ghost button--small';
            reinstall.dataset.databaseMode = 'reinstall';
            reinstall.textContent = runtime.dbReinstallSubmit || runtime.dbReinstallAction || '确认清空并重新安装';
            reinstall.disabled = true;
            destructive.append(label, reinstall);
            actions.appendChild(destructive);
        }

        container.appendChild(actions);
    }



    // ==================== 开始：后台标签性能保护 ====================
    document.addEventListener('visibilitychange', () => {
        document.documentElement.classList.toggle('installer-is-hidden', document.hidden);
    });
    document.documentElement.classList.toggle('installer-is-hidden', document.hidden);
    // ==================== 结束：后台标签性能保护 ====================

    // ==================== 开始：首次页面启动 ====================
    if (isInstallerNavigationUrl(new URL(window.location.href))) {
        window.history.replaceState({ step: runtime.step || 1 }, '', window.location.href);
    }
    initPage();
    initWelcomeTitleTypewriter();
    initWelcomeClock();
    initWelcomeFontGate();
    if (document.body.dataset.step === '3') {
        clearEnvironmentRefreshQuery();
    }
    // ==================== 结束：首次页面启动 ====================
})();
