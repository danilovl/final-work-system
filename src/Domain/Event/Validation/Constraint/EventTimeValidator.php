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

namespace App\Domain\Event\Validation\Constraint;

use App\Infrastructure\Constant\{
    CompareConstant,
    DateFormatConstant
};
use App\Infrastructure\Helper\CompareHelper;
use App\Domain\Event\Model\EventModel;
use App\Domain\EventType\Constant\EventTypeConstant;
use Override;
use Symfony\Component\Validator\{
    Constraint,
    ConstraintValidator
};
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class EventTimeValidator extends ConstraintValidator
{
    #[Override]
    public function validate(mixed $value, Constraint $constraint): void
    {
        if ($value === null) {
            return;
        }

        if (!$constraint instanceof EventTime) {
            throw new UnexpectedTypeException($constraint, EventTime::class);
        }

        if (!$value instanceof EventModel) {
            throw new UnexpectedTypeException($value, EventModel::class);
        }

        switch ($value->type->getId()) {
            case EventTypeConstant::CONSULTATION->value:
                if ($value->address === null) {
                    $this->context
                        ->buildViolation('This value should not be blank.')
                        ->atPath('address')
                        ->addViolation();
                }

                break;
            case EventTypeConstant::PERSONAL->value:
                if ($value->name === null) {
                    $this->context
                        ->buildViolation('This value should not be blank.')
                        ->atPath('name')
                        ->addViolation();
                }
        }

        $isStartEqualEnd = CompareHelper::compareDateTime(
            first: $value->start,
            second: $value->end,
            condition: CompareConstant::EQUAL
        );
        if ($isStartEqualEnd) {
            $this->context
                ->buildViolation('This value should not be equal to {{ compared_value }}.')
                ->setParameter('{{ compared_value }}', $value->start->format(DateFormatConstant::DATE_TIME->value))
                ->atPath('end')
                ->addViolation();
        }

        $isStartMoreEnd = CompareHelper::compareDateTime(
            first: $value->start,
            second: $value->end,
            condition: CompareConstant::MORE
        );
        if ($isStartMoreEnd) {
            $this->context
                ->buildViolation('This value should be greater than {{ compared_value }}.')
                ->setParameter('{{ compared_value }}', $value->start->format(DateFormatConstant::DATE_TIME->value))
                ->atPath('start')
                ->addViolation();
        }
    }
}
