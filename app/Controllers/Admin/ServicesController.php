<?php
namespace App\Controllers\Admin;

use App\Core\Database;
use App\Services\{ConversionService, ServiceSettings};

/** Admin > Money > Paid services: price, validity period and end date for the AI CV revamp; reference letters; converters. */
class ServicesController extends BaseAdminController
{
    protected array $roles = ['admin', 'finance_manager'];

    public function index(): void
    {
        $tz = $this->defaultTz();
        $cv = ServiceSettings::get('cv_revamp');
        $orders = Database::all("SELECT so.*, u.first_name, u.last_name, u.email FROM service_orders so JOIN users u ON u.id = so.user_id ORDER BY so.id DESC LIMIT 30");
        $this->page('admin/services/index', [
            'title' => 'Paid services', 'tz' => $tz, 'cv' => $cv, 'cvInput' => ['starts' => $this->toInput($cv['starts_at'] ?: null, $tz), 'ends' => $this->toInput($cv['ends_at'] ?: null, $tz)],
            'offer' => ServiceSettings::cvOffer(), 'ref' => ServiceSettings::get('reference_letter'), 'conv' => ServiceSettings::get('converters'),
            'engines' => ConversionService::engines(), 'orders' => $orders,
        ]);
    }

    public function save(): void
    {
        $back = '/admin/services'; $tz = $this->defaultTz();
        $in = fn(string $k) => trim((string) $this->request->post($k, ''));
        $num = function (string $k) use ($in, $back) { $v = $in($k); if ($v === '' ) { return 0.0; } if (!is_numeric($v) || (float) $v < 0) { $this->done('Prices and numbers must be zero or more.', $back, 'error'); } return (float) $v; };

        $cvOn = $this->request->post('cv_enabled') === '1'; $cvPrice = $num('cv_price'); $days = (int) $num('cv_valid_days');
        $starts = $in('cv_starts') !== '' ? $this->fromInput($in('cv_starts'), $tz) : null;
        $ends = ($in('cv_ends') !== '' && $this->request->post('cv_clear_end') !== '1') ? $this->fromInput($in('cv_ends'), $tz) : null;
        if ($cvOn && $cvPrice <= 0) { $this->done('Set a CV revamp price above 0 before switching it on.', $back, 'error'); }
        if ($days < 1 || $days > 365) { $this->done('"Valid for" must be between 1 and 365 days.', $back, 'error'); }
        if ($starts && $ends && strtotime($ends . ' UTC') <= strtotime($starts . ' UTC')) { $this->done('The end date must be after the start date.', $back, 'error'); }

        $refOn = $this->request->post('ref_enabled') === '1'; $refPrice = $num('ref_price');
        $convOn = $this->request->post('conv_enabled') === '1'; $limit = (int) $num('conv_limit');
        if ($limit < 1 || $limit > 500) { $this->done('The daily converter limit must be between 1 and 500.', $back, 'error'); }

        ServiceSettings::save('cv_revamp', ['enabled' => $cvOn ? '1' : '0', 'price' => (string) $cvPrice, 'starts_at' => (string) $starts, 'ends_at' => (string) $ends, 'valid_days' => (string) $days], $this->adminId());
        ServiceSettings::save('reference_letter', ['enabled' => $refOn ? '1' : '0', 'price' => (string) $refPrice, 'free_for_learners' => $this->request->post('ref_free') === '1' ? '1' : '0'], $this->adminId());
        ServiceSettings::save('converters', ['enabled' => $convOn ? '1' : '0', 'daily_limit' => (string) $limit], $this->adminId());
        $this->audit('services.settings', 'platform_setting', null, null, ['cv_enabled' => $cvOn, 'cv_price' => $cvPrice, 'cv_valid_days' => $days, 'cv_ends' => $ends, 'ref_enabled' => $refOn, 'ref_price' => $refPrice]);
        $msg = 'Saved.';
        if ($ends && strtotime($ends . ' UTC') <= time()) { $msg .= ' Note: the CV revamp end date has already passed, so it is closed right now.'; }
        $this->done($msg, $back);
    }
}
