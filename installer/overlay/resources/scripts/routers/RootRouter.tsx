import React, { lazy, Suspense } from 'react';
import { useLocation } from 'react-router-dom';
import { useStoreState } from '@/state/hooks';
import Spinner from '@/components/elements/Spinner';

const DashboardRouter = lazy(() => import(/* webpackChunkName: "dashboard" */ '@/routers/DashboardRouter'));
const LandingContainer = lazy(() => import(/* webpackChunkName: "landing" */ '@/components/landing/LandingContainer'));
const LegalContainer = lazy(() => import(/* webpackChunkName: "legal" */ '@/components/legal/LegalContainer'));

export default () => {
    const isAuthenticated = useStoreState((state) => !!state.user.data?.uuid);
    const location = useLocation();

    if (location.pathname === '/tos' || location.pathname === '/policy') {
        return (
            <Suspense fallback={<Spinner centered />}>
                <LegalContainer kind={location.pathname === '/tos' ? 'tos' : 'policy'} />
            </Suspense>
        );
    }

    if (isAuthenticated) {
        return (
            <Spinner.Suspense>
                <DashboardRouter />
            </Spinner.Suspense>
        );
    }

    return (
        <Suspense fallback={<Spinner centered />}>
            <LandingContainer />
        </Suspense>
    );
};