import app from 'flarum/admin/app';
import Extend from 'flarum/common/extenders';
import LinkButton from 'flarum/common/components/LinkButton';
import { lockable } from './lockable';

const trans = (key: string) => app.translator.trans(`fof-horizon.admin.settings.${key}`);

const retention = (type: string, section: string) =>
  lockable(`trim.${type}`, {
    type: 'number',
    section,
    min: 1,
    setting: `fof-horizon.trim.${type}`,
    label: trans(`trim_${type}`),
    help: trans(`trim_${type}_help`),
  });

export default [
  new Extend.Admin()
    .customSetting(
      () => (
        <div className="HorizonSettings-dashboardLink">
          <LinkButton
            icon="fas fa-external-link-alt"
            className="Button"
            href={app.forum.attribute('adminUrl') + '/horizon'}
            external={true}
            target="_blank"
          >
            {app.translator.trans('fof-horizon.admin.stats.full_dashboard')}
          </LinkButton>
        </div>
      ),
      100
    )
    .tab(() => ({ id: 'workers', icon: 'fas fa-server', label: trans('workers_tab') }), 20)
    .tab(() => ({ id: 'history', icon: 'fas fa-clock-rotate-left', label: trans('history_tab') }), 10)
    .section(() => ({ id: 'mail', tab: 'workers', icon: 'fas fa-envelope', label: trans('mail_title'), description: trans('mail_help') }), 40)
    .section(
      () => ({ id: 'workers', tab: 'workers', icon: 'fas fa-microchip', label: trans('supervisor_title'), description: trans('supervisor_help') }),
      30
    )
    .section(() => ({ id: 'trim', tab: 'history', icon: 'fas fa-list-check', label: trans('trim_title'), description: trans('trim_help') }), 20)
    .section(
      () => ({
        id: 'trim-failed',
        tab: 'history',
        icon: 'fas fa-triangle-exclamation',
        label: trans('trim_failed_title'),
        description: trans('trim_failed_title_help'),
      }),
      10
    )
    .setting(
      () =>
        lockable('email_concurrency', {
          type: 'number',
          section: 'mail',
          min: 1,
          setting: 'fof-horizon.email_concurrency',
          label: trans('email_concurrency'),
          help: trans('email_concurrency_help'),
          placeholder: 1,
        }),
      95
    )
    .setting(
      () =>
        lockable('memory_limit', {
          type: 'number',
          section: 'workers',
          min: 64,
          setting: 'fof-horizon.memory_limit',
          label: trans('memory_limit'),
          help: trans('memory_limit_help'),
        }),
      90
    )
    .setting(() => retention('pending', 'trim'), 89)
    .setting(() => retention('completed', 'trim'), 88)
    .setting(() => retention('monitored', 'trim'), 87)
    .setting(() => retention('recent', 'trim'), 86)
    .setting(() => retention('failed', 'trim-failed'), 85)
    .setting(() => retention('recent_failed', 'trim-failed'), 84),
];
