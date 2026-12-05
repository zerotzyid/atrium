import React from 'react';
import { NavLink, Route, Switch } from 'react-router-dom';
import AppShell from '@/components/layout/AppShell';
import DashboardContainer from '@/components/dashboard/DashboardContainer';
import BillingContainer from '@/components/dashboard/BillingContainer';
import PackagesContainer from '@/components/dashboard/PackagesContainer';
import TicketsContainer from '@/components/dashboard/TicketsContainer';
import AffiliateContainer from '@/components/dashboard/AffiliateContainer';
import ServersContainer from '@/components/dashboard/ServersContainer';
import CheckoutContainer from '@/components/dashboard/CheckoutContainer';
import PayContainer from '@/components/dashboard/PayContainer';
import ProvisioningContainer from '@/components/dashboard/ProvisioningContainer';
import { NotFound } from '@/components/elements/ScreenBlock';
import TransitionRouter from '@/TransitionRouter';
import SubNavigation from '@/components/elements/SubNavigation';
import { useLocation } from 'react-router';
import Spinner from '@/components/elements/Spinner';
import routes from '@/routers/routes';

export default () => {
    const location = useLocation();

    return (
        <AppShell>
            {location.pathname.startsWith('/account') && (
                <SubNavigation>
                    <div>
                        {routes.account
                            .filter((route) => !!route.name)
                            .map(({ path, name, exact = false }) => (
                                <NavLink key={path} to={`/account/${path}`.replace('//', '/')} exact={exact}>
                                    {name}
                                </NavLink>
                            ))}
                    </div>
                </SubNavigation>
            )}
            <TransitionRouter>
                <React.Suspense fallback={<Spinner centered />}>
                    <Switch location={location}>
                        <Route path={'/'} exact>
                            <DashboardContainer />
                        </Route>
                        <Route path={'/servers'} exact>
                            <ServersContainer />
                        </Route>
                        <Route path={'/billing'} exact>
                            <BillingContainer />
                        </Route>
                        <Route path={'/checkout/tier/:tierId/:planId'} exact>
                            <CheckoutContainer />
                        </Route>
                        <Route path={'/checkout/:id'} exact>
                            <CheckoutContainer />
                        </Route>
                        <Route path={'/pay/:id'} exact>
                            <PayContainer />
                        </Route>
                        <Route path={'/provisioning/:id'} exact>
                            <ProvisioningContainer />
                        </Route>
                        <Route path={'/packages'} exact>
                            <PackagesContainer />
                        </Route>
                        <Route path={'/tickets'} exact>
                            <TicketsContainer />
                        </Route>
                        <Route path={'/affiliate'} exact>
                            <AffiliateContainer />
                        </Route>
                        {routes.account.map(({ path, component: Component }) => (
                            <Route key={path} path={`/account/${path}`.replace('//', '/')} exact>
                                <Component />
                            </Route>
                        ))}
                        <Route path={'*'}>
                            <NotFound />
                        </Route>
                    </Switch>
                </React.Suspense>
            </TransitionRouter>
        </AppShell>
    );
};
