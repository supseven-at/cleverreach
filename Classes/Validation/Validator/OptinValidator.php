<?php

declare(strict_types=1);

namespace Supseven\Cleverreach\Validation\Validator;

use Supseven\Cleverreach\DTO\RegistrationRequest;
use Supseven\Cleverreach\Service\ApiService;
use Supseven\Cleverreach\Service\ConfigurationService;
use TYPO3\CMS\Core\Utility\MathUtility;
use TYPO3\CMS\Extbase\Validation\Error;
use TYPO3\CMS\Extbase\Validation\Validator\AbstractValidator;

/**
 * Validate data of a reciver DTO for opt-in process
 *
 * @author Georg Großberger <g.grossberger@supseven.at>
 */
class OptinValidator extends AbstractValidator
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
            $this->addError('Receiver missing', 10001);

            return;
        }

        $email = filter_var($value->email, FILTER_SANITIZE_EMAIL);

        if (!$email || $email !== $value->email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->result->forProperty('email')->addError(new Error('Email invalid', 10002));
        }

        if ($value->agreed !== true) {
            $this->result->forProperty('agreed')->addError(new Error('Not accepted', 10003));
        }

        $newsletters = $this->configurationService->getCurrentNewsletters();
        $allowedGroupIds = array_map(static fn ($id) => (int)$id, array_column($newsletters, 'groupId'));

        if (empty($newsletters)) {
            $this->result->forProperty('groupId')->addError(new Error('no group ID', 1594194662));
        }

        if (empty($value->getGroups()) || count($value->getGroups()) > count($allowedGroupIds)) {
            $this->result->forProperty('groupId')->addError(new Error('unknown newsletter', 10004));
        }

        foreach ($value->getGroups() as $groupId) {
            if (strlen((string)$groupId) < 1 || strlen((string)$groupId) > 32 || !MathUtility::canBeInterpretedAsInteger($groupId)) {
                $this->result->forProperty('groupId')->addError(new Error('unknown newsletter', 10004));
            } elseif (!in_array($groupId, $allowedGroupIds)) {
                $this->result->forProperty('groupId')->addError(new Error('unknown newsletter', 10004));
            } elseif (!$this->configurationService->isTestEmail($email)) {
                $receiver = $this->apiService->getReceiverOfGroup($value->email, $groupId);

                if ($receiver && $receiver->isActive()) {
                    $this->result->forProperty('groupId')->addError(new Error('already registered', 10005));
                }
            }
        }
    }
}
