<?php declare(strict_types=1);

/**
 *
 * This file is part of the FinalWorkSystem project.
 * (c) Vladimir Danilov
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 *
 */

namespace App\Infrastructure\Validation\Constraint;

use App\Infrastructure\Constant\CompareConstant;
use App\Infrastructure\Helper\{
    CompareHelper,
    DateHelper
};
use App\Infrastructure\Service\TranslatorService;
use DateTimeImmutable;
use Override;
use Symfony\Component\Validator\{
    Constraint,
    ConstraintValidator
};
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class FirstWeekDayValidator extends ConstraintValidator
{
    public function __construct(private readonly TranslatorService $translator) {}

    #[Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if ($value === null) {
            return;
        }

        if (!$constraint instanceof FirstWeekDay) {
            throw new UnexpectedTypeException($constraint, FirstWeekDay::class);
        }

        if (!$value instanceof DateTimeImmutable) {
            throw new UnexpectedTypeException($value, DateTimeImmutable::class);
        }

        $startWeekTest = DateHelper::actualWeekStartByDate(clone $value);
        $isNotWeekStart = CompareHelper::compareDateTime(
            first: $value,
            second: $startWeekTest,
            condition: CompareConstant::NOT_EQUAL
        );
        if (!$isNotWeekStart) {
            return;
        }

        $this->context
            ->buildViolation($this->translator->trans($constraint->message))
            ->setTranslationDomain('messages')
            ->atPath('start')
            ->addViolation();
    }
}
