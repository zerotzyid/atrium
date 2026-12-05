import React, { lazy, useEffect } from 'react';
import { hot } from 'react-hot-loader/root';
import { Route, Router, Switch } from 'react-router-dom';
import { StoreProvider } from 'easy-peasy';
import { store } from '@/state';
import { SiteSettings } from '@/state/settings';
import ProgressBar from '@/components/elements/ProgressBar';
import { NotFound } from '@/components/elements/ScreenBlock';
import tw from 'twin.macro';
import GlobalStylesheet from '@/assets/css/GlobalStylesheet';
import { history } from '@/components/history';
import { setupInterceptors } from '@/api/interceptors';
import AuthenticatedRoute from '@/components/elements/AuthenticatedRoute';
import RootRouter from '@/routers/RootRouter';
import { ServerContext } from '@/state/server';
import '@/assets/tailwind.css';
import Spinner from '@/components/elements/Spinner';

const ServerRouter = lazy(() => import(/* webpackChunkName: "server" */ '@/routers/ServerRouter'));
const AuthenticationRouter = lazy(() => import(/* webpackChunkName: "auth" */ '@/routers/AuthenticationRouter'));

interface ExtendedWindow extends Window {
    SiteConfiguration?: SiteSettings;
    PterodactylUser?: {
        uuid: string;
        username: string;
        email: string;
        /* eslint-disable camelcase */
        root_admin: boolean;
        use_totp: boolean;
        language: string;
        updated_at: string;
        created_at: string;
        /* eslint-enable camelcase */
    };
}

setupInterceptors(history);

const App = () => {
    const { PterodactylUser, SiteConfiguration } = window as ExtendedWindow;
    if (PterodactylUser && !store.getState().user.data) {
        store.getActions().user.setUserData({
            uuid: PterodactylUser.uuid,
            username: PterodactylUser.username,
            email: PterodactylUser.email,
            language: PterodactylUser.language,
            rootAdmin: PterodactylUser.root_admin,
            useTotp: PterodactylUser.use_totp,
            createdAt: new Date(PterodactylUser.created_at),
            updatedAt: new Date(PterodactylUser.updated_at),
        });
    }

    if (!store.getState().settings.data) {
        store.getActions().settings.setSettings(SiteConfiguration!);
    }

    useEffect(() => {
        const boot = document.getElementById('boot');
        if (!boot) return;
        const statusEl = document.getElementById('boot-status');
        const start = Date.now();
        let finished = false;
        let timer: number | undefined;

        // Redirect to the license page when the panel is locked (token missing/invalid).
        fetch('/api/public/license')
            .then((r) => r.json())
            .then((d) => {
                const data = d?.data;
                if (data && data.enabled && data.licensed === false) {
                    window.location.href = '/lisensi';
                }
            })
            .catch(() => {
                /* ignore */
            });

        const showError = () => {
            boot.innerHTML = `<div class="boot-card"><div class="boot-error">Gagal memuat panel. Periksa koneksi atau coba lagi.</div><button class="boot-retry" id="boot-retry">Coba lagi</button></div>`;
            const retry = document.getElementById('boot-retry');
            if (retry) retry.addEventListener('click', () => window.location.reload());
        };

        const isAuthRoute = window.location.pathname.startsWith('/auth');
        const isGuest = !(window as ExtendedWindow).PterodactylUser;
        const isPublicRoute = isAuthRoute || isGuest;

        const tick = () => {
            if (finished) return;
            const user = store.getState().user.data;
            const settings = store.getState().settings.data;
            if (settings && (user || isPublicRoute)) {
                finished = true;
                if (statusEl) statusEl.textContent = 'Siap';
                boot.classList.add('out');
                window.setTimeout(() => boot.remove(), 450);
                return;
            }
            if (Date.now() - start > 5000) {
                finished = true;
                showError();
                return;
            }
            if (statusEl) {
                statusEl.textContent = Date.now() - start < 1200 ? 'Menghubungkan ke panel…' : 'Memuat data akun…';
            }
            timer = window.setTimeout(tick, 100);
        };
        timer = window.setTimeout(tick, 50);
        return () => {
            if (timer) window.clearTimeout(timer);
        };
    }, []);

    return (
        <>
            <GlobalStylesheet />
            <StoreProvider store={store}>
                <ProgressBar />
                <div css={tw`mx-auto w-auto`}>
                    <Router history={history}>
                        <Switch>
                            <Route path={'/auth'}>
                                <Spinner.Suspense>
                                    <AuthenticationRouter />
                                </Spinner.Suspense>
                            </Route>
                            <AuthenticatedRoute path={'/server/:id'}>
                                <Spinner.Suspense>
                                    <ServerContext.Provider>
                                        <ServerRouter />
                                    </ServerContext.Provider>
                                </Spinner.Suspense>
                            </AuthenticatedRoute>
                            <Route path={'/'}>
                                <RootRouter />
                            </Route>
                            <Route path={'*'}>
                                <NotFound />
                            </Route>
                        </Switch>
                    </Router>
                </div>
            </StoreProvider>
        </>
    );
};

export default hot(App);
