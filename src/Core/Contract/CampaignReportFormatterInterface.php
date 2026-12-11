<?php

declare(strict_types=1);

namespace App\Core\Contract;

use App\Core\Campaign\CampaignReport;

/**
 * **Formater un rapport de campagne** — markdown pour le fichier/stdout, JSON pour la homepage.
 */
interface CampaignReportFormatterInterface
{
    public function formatMarkdown(CampaignReport $report): string;

    public function formatJson(CampaignReport $report): string;
}
