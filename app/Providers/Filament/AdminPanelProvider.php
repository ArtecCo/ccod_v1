<?php

namespace App\Providers\Filament;

use App\Filament\Pages\ClientNotifications;
use App\Filament\Auth\Login as MfaLogin;
use App\Filament\Auth\BoschAppAuthentication;
use App\Filament\GlobalSearch\NavigationOnlyGlobalSearchProvider;
use App\Filament\Resources\AccessRequests\AccessRequestResource;
use App\Filament\Resources\AzureSubscriptions\AzureSubscriptionResource;
use App\Filament\Resources\Documentations\DocumentationResource;
use App\Filament\Resources\Projects\ProjectResource;
use App\Filament\Resources\NotificationRules\NotificationRuleResource;
use App\Filament\Resources\TeamsWebhooks\TeamsWebhookResource;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Teams\TeamResource;
use App\Filament\Resources\UserGroups\UserGroupResource;
use App\Filament\Resources\UserInvitations\UserInvitationResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\AzureSubscription;
use App\Models\Developer;
use App\Models\User;
use App\Services\AccessAuthorizationService;
use App\Support\FilamentStyling;
use Filament\Support\Facades\FilamentView;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationBuilder;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use App\Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Filament\Widgets\AccountWidget;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel->default()->id('admin')->path('')->login(MfaLogin::class)->multiFactorAuthentication([BoschAppAuthentication::make()->brandName('CCOD')->recoverable()], isRequired: true)->spa()->topbar(false)->globalSearch(NavigationOnlyGlobalSearchProvider::class)
            ->brandName(fn (): string => FilamentStyling::brandName())
            ->brandLogo(fn (): ?string => FilamentStyling::logoLight())
            ->darkModeBrandLogo(fn (): ?string => FilamentStyling::logoDark())
            ->favicon(fn (): ?string => FilamentStyling::favicon())
            ->colors(FilamentStyling::colors())
            ->sidebarWidth('16rem')->sidebarCollapsibleOnDesktop()
            ->maxContentWidth(\Filament\Support\Enums\Width::Full)
            ->navigation(function (NavigationBuilder $builder): NavigationBuilder {
                $user = auth()->guard('web')->user();
                $developer = auth()->guard('developers')->user();
                $authz = app(AccessAuthorizationService::class);
                $subscriptions = $user ? $authz->subscriptionsForNavigation($user) : collect();

                $groups = $subscriptions
                    ->groupBy(function (AzureSubscription $subscription): string {
                        $project = $subscription->projects->first();
                        if ($project === null || $project->businessUnit === null) return 'unassigned';
                        return (string) $project->businessUnit->getKey().'|'.$project->getKey();
                    })
                    ->sortBy(function ($items): string {
                        $subscription = $items->first();
                        $project = $subscription->projects->first();
                        return $project?->businessUnit?->name.'|'.$project?->name ?? 'Unassigned subscriptions';
                    })
                    ->map(function ($items) {
                        $subscription = $items->first();
                        $project = $subscription->projects->first();
                        $businessUnit = $project?->businessUnit;
                        $label = $project && $businessUnit ? $businessUnit->name.' / '.$project->name : 'Unassigned subscriptions';
                        return NavigationGroup::make($label)->icon(Heroicon::OutlinedCloud)->collapsible()->extraSidebarAttributes(['class' => 'ccod-sidebar-project-group'])->items(
                            $items->sortBy(fn (AzureSubscription $item): string => $item->display_name)
                                ->map(fn (AzureSubscription $item) => NavigationItem::make($item->display_name)->icon(Heroicon::OutlinedKey)->url(AzureSubscriptionResource::getUrl('view', ['record' => $item]))->isActiveWhen(fn (): bool => request()->url() === AzureSubscriptionResource::getUrl('view', ['record' => $item])))
                                ->all()
                        );
                    })->values()->all();

                $management = [];
                if ($user instanceof User) {
                    if ($authz->hasPermission($user, 'users.invitations.create')) $management[] = NavigationItem::make('User invitations')->icon(Heroicon::OutlinedEnvelope)->url(UserInvitationResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.user-invitations.*'));
                    if ($authz->hasPermission($user, 'users.view')) $management[] = NavigationItem::make('Users')->icon(Heroicon::OutlinedUsers)->url(UserResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.users.*'));
                    if ($authz->hasPermission($user, 'users.edit')) $management[] = NavigationItem::make('User Groups')->icon(Heroicon::OutlinedUserGroup)->url(UserGroupResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.user-groups.*'));
                    if ($authz->hasPermission($user, 'business_units.view')) $management[] = NavigationItem::make('Business Units')->icon(Heroicon::OutlinedUserGroup)->url(TeamResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.teams.*'));
                    if ($authz->hasPermission($user, 'projects.view')) $management[] = NavigationItem::make('Projects')->icon(Heroicon::OutlinedRectangleStack)->url(ProjectResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.projects.*'));
                    if ($authz->hasPermission($user, 'subscriptions.view')) $management[] = NavigationItem::make('Subscriptions')->icon(Heroicon::OutlinedCloud)->url(AzureSubscriptionResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.azure-subscriptions.*'));
                    if ($authz->hasPermission($user, 'roles.view')) $management[] = NavigationItem::make('Roles & Permissions')->icon(Heroicon::OutlinedShieldCheck)->url(RoleResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.roles.*'));
                    if ($authz->hasPermission($user, 'users.access_requests.view')) $management[] = NavigationItem::make('Access Requests')->icon(Heroicon::OutlinedKey)->url(AccessRequestResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.access-requests.*'));
                    if ($authz->hasPermission($user, 'notifications.rules.manage')) $management[] = NavigationItem::make('Notification Rules')->icon('heroicon-o-adjustments-horizontal')->url(NotificationRuleResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.notification-rules.*'));
                    if ($authz->hasPermission($user, 'notifications.webhooks.manage')) $management[] = NavigationItem::make('Webhook Destinations')->icon('heroicon-o-chat-bubble-left-right')->url(TeamsWebhookResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.teams-webhooks.*'));
                }

                if ($developer instanceof Developer && $developer->is_active) {
                    $management[] = NavigationItem::make('User Groups')->icon(Heroicon::OutlinedUserGroup)->url(UserGroupResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.user-groups.*'));
                }

                $baseItems = [];
                if ($user instanceof User) $baseItems[] = NavigationItem::make('Dashboard')->icon(Heroicon::OutlinedHome)->url(Dashboard::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.dashboard'));
                $baseItems[] = NavigationItem::make('Notifications')->icon(Heroicon::OutlinedBell)->url(ClientNotifications::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.notifications'));
                $baseItems[] = NavigationItem::make('Legal')->icon(Heroicon::OutlinedScale)->url(\\App\\Filament\\Pages\\Legal\\Legal::getUrl(panel: 'admin'))->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.pages.legal'));
                if ($user instanceof User && $authz->hasPermission($user, 'documentation.view')) $baseItems[] = NavigationItem::make('Documentation')->icon(Heroicon::OutlinedDocumentText)->url(DocumentationResource::getUrl())->isActiveWhen(fn (): bool => request()->routeIs('filament.admin.resources.documentations.*'));

                $base = NavigationGroup::make()->items($baseItems);
                $all = [$base, ...$groups];
                if ($management !== []) $all[] = NavigationGroup::make('Administration')->icon(Heroicon::OutlinedCog6Tooth)->items($management);

                return $builder->groups($all);
            })
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\\Filament\\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\\Filament\\Pages')
            ->pages([Dashboard::class, ClientNotifications::class, \App\Filament\Pages\Profile::class])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\\Filament\\Widgets')
            ->widgets([AccountWidget::class])
            ->middleware([EncryptCookies::class, AddQueuedCookiesToResponse::class, StartSession::class, AuthenticateSession::class, ShareErrorsFromSession::class, VerifyCsrfToken::class, SubstituteBindings::class, DisableBladeIconComponents::class, DispatchServingFilamentEvent::class])
            ->authMiddleware([Authenticate::class])
            ->sidebarWidth('18rem')->sidebarCollapsibleOnDesktop()->sidebarCollapsibleOnDesktop()
            ->bootUsing(function () {
                FilamentView::registerRenderHook('panels::styles.after', fn (): HtmlString => new HtmlString('<style>.fi-sidebar-nav,.fi-sidebar-nav-groups,.fi-sidebar-group,aside.fi-sidebar nav,aside.fi-sidebar div{scrollbar-width:none!important;-ms-overflow-style:none!important}.fi-sidebar-nav::-webkit-scrollbar,.fi-sidebar-nav-groups::-webkit-scrollbar,.fi-sidebar-group::-webkit-scrollbar,aside.fi-sidebar nav::-webkit-scrollbar,aside.fi-sidebar div::-webkit-scrollbar{display:none!important;width:0;height:0;background:transparent}*{user-select:none!important}.fi-sidebar{box-shadow:inset -1px 0 0 rgba(0,0,0,.18)!important;transition:width .3s ease-in-out,transform .3s ease-in-out!important}.dark .fi-sidebar{box-shadow:inset 0 0 0 rgba(255,255,255,.18)!important}.fi-sidebar-nav{padding-top:.5rem!important}.fi-sidebar-item-grouped-border{display:none!important}.fi-sidebar-group .fi-sidebar-item-icon{display:block!important}.ccod-sidebar-project-group .fi-sidebar-group-label{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.ccod-sidebar-project-name{display:inline-block;max-width:12rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;vertical-align:bottom}html .ccod-score-health[data-score-health="healthy"] .fi-wi-stats-overview-stat-value{color:#15803d!important}html .ccod-score-health[data-score-health="unhealthy"] .fi-wi-stats-overview-stat-value{color:#dc2626!important}html.dark .ccod-score-health[data-score-health="healthy"] .fi-wi-stats-overview-stat-value{color:#4ade80!important}html.dark .ccod-score-health[data-score-health="unhealthy"] .fi-wi-stats-overview-stat-value{color:#f87171!important}html{font-size:13px!important;scrollbar-gutter:stable}.fi-section,.fi-ta-ctn,.fi-modal-window{padding:.6rem!important;border-radius:var(--ccod-corner-radius,.375rem)!important}.fi-section-header,.fi-ta-header{padding-bottom:.35rem!important;margin-bottom:.35rem!important}.fi-sidebar-item-button{padding-top:.2rem!important;padding-bottom:.2rem!important;margin-top:.05rem!important;margin-bottom:.05rem!important}.fi-sidebar-group-label{padding-top:.2rem!important;padding-bottom:.2rem!important;margin-bottom:0!important}.fi-badge{font-size:0.9rem!important;line-height:1.2rem!important;text-transform:capitalize!important}.fi-sidebar-nav-groups{gap:.25rem!important}.grid{gap:.6rem!important}.fi-fo-field-wrp{margin-bottom:.4rem!important}.fi-ta-table th{padding-top:1rem!important;padding-bottom:1rem!important}.fi-ta-table td{padding-top:.2rem!important;padding-bottom:.2rem!important}.dark .fi-sidebar{border-inline-end:1px solid #343a40!important}</style>'));
                FilamentView::registerRenderHook('panels::body.end', fn (): string => view('filament.partials.navigation-search-behavior')->render());
                FilamentView::registerRenderHook('panels::body.end', fn (): string => view('filament.partials.notification-poller')->render());
                FilamentView::registerRenderHook('panels::body.end', fn (): string => view('filament.partials.cloud-loader')->render());
                FilamentView::registerRenderHook('panels::body.end', fn (): string => view('filament.partials.sidebar-collapse-all')->render());
                FilamentView::registerRenderHook('panels::body.end', fn (): string => view('filament.partials.documentation-image-modal')->render());
            });
    }
}
