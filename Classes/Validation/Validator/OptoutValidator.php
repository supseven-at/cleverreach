<?php

declare(strict_types=1);

namespace Supseven\Cleverreach\Validation\Validator;

use Supseven\Cleverreach\DTO\RegistrationRequest;
use Supseven\Cleverreach\Service\ApiService;
use Supseven\Cleverreach\Service\ConfigurationService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Extbase\Validation\Error;
use TYPO3\CMS\Extbase\Validation\Validator\AbstractValidator;

/**
 * Validate data of a reciver DTO for opt out process
 *
 * @author Georg Großberger <g.grossberger@supseven.at>
 */
class OptoutValidator extends AbstractValidator
{
    protected $acceptsEmptyValues = false;

    public function __construct(
        private readonly ApiService $apiService,
        private readonly ConfigurationService $configurationService
    ) {
    }

    protected function isValid($value): void
    {
        if (!$value instanceof RegistrationRequest) {
            $this->addError('Receiver missing', 20001);

            return;
        }

        $email = filter_var($value->email, FILTER_SANITIZE_EMAIL);

        if (!$email || $email !== $value->email || !GeneralUtility::validEmail($email)) {
            $this->result->forProperty('email')->addError(new Error('Email invalid', 20002));
        }

        $newsletters = $this->configurationService->getCurrentNewsletters();
        $allowedGroupIds = array_map(static fn ($id) => (int)$id, array_column($newsletters, 'groupId'));

        if (empty($allowedGroupIds)) {
            $this->result->forProperty('groupId')->addError(new Error('no group IDs configured', 1594195300));
        }

        if (empty($value->getGroups()) || count($value->getGroups()) > count($allowedGroupIds)) {
            $this->result->forProperty('groupId')->addError(new Error('unknown newsletter', 20004));
        }

        foreach ($value->getGroups() as $groupId) {
            if (strlen((string)$groupId) < 1 || strlen((string)$groupId) > 32 || !MathUtility::canBeInterpretedAsInteger($groupId)) {
                $this->result->forProperty('groupId')->addError(new Error('unknown newsletter', 10004));
            } elseif (!in_array($groupId, $allowedGroupIds)) {
                $this->result->forProperty('groupId')->addError(new Error('unknown newsletter', 20004));
            } elseif (!$this->configurationService->isTestEmail($email)
                && !$this->apiService->isReceiverOfGroup($value->email, $groupId)) {
                $this->result->forProperty('groupId')->addError(new Error('not subscribed', 20005));
            }
        }
    }
}
