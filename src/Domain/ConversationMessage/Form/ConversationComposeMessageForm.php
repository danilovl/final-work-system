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

namespace App\Domain\ConversationMessage\Form;

use App\Infrastructure\Constant\DateFormatConstant;
use App\Domain\Conversation\Entity\Conversation;
use App\Domain\Conversation\Helper\ConversationHelper;
use App\Domain\ConversationMessage\Model\ConversationComposeMessageModel;
use App\Domain\ConversationMessage\Validation\Constraint\ConversationMessageName;
use App\Domain\User\Entity\User;
use App\Domain\User\Helper\UserRoleHelper;
use Override;
use Symfony\Component\Form\{
    AbstractType,
    FormBuilderInterface
};
use Symfony\Component\Form\Extension\Core\Type\{
    TextType,
    ChoiceType,
    TextareaType
};
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Contracts\Translation\TranslatorInterface;

class ConversationComposeMessageForm extends AbstractType
{
    final public const string NAME = 'conversation_compose_message';

    public function __construct(private readonly TranslatorInterface $translator) {}

    /**
     * @param array{user: User, conversations: Conversation[]} $options
     */
    #[Override]
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $user = $options['user'];
        $isMultiple = UserRoleHelper::isSupervisor($user);

        $conversationOptions = [
            'required' => true,
            'multiple' => $isMultiple,
            'choices' => $options['conversations'],
            'choice_label' => fn (Conversation $conversation): string => $this->choiceLabelConversation($conversation, $user),
            'constraints' => [
                new NotBlank
            ]
        ];

        if (!$isMultiple) {
            $conversationOptions['getter'] = static fn (ConversationComposeMessageModel $model): ?Conversation => $model->getFirstConversation();
        }

        $builder
            ->add('name', TextType::class, [
                'required' => false,
                'constraints' => [
                    new ConversationMessageName
                ],
            ])
            ->add('conversation', ChoiceType::class, $conversationOptions)
            ->add('content', TextareaType::class, [
                'required' => true,
                'data' => $user->getMessageHeaderFooter(),
                'constraints' => [
                    new NotBlank
                ],
                'empty_data' => ''
            ]);

        $isSupervisor = UserRoleHelper::isSupervisor($user);
        if (!$isSupervisor) {
            $builder->remove('name');
        }
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver
            ->setDefaults([
                'data_class' => ConversationComposeMessageModel::class
            ])
            ->setRequired([
                'user',
                'conversations'
            ])
            ->setAllowedTypes('user', User::class)
            ->setAllowedTypes('conversations', 'iterable');
    }

    #[Override]
    public function getBlockPrefix(): string
    {
        return self::NAME;
    }

    private function choiceLabelConversation(Conversation $conversation, User $user): string
    {
        $title = '';
        $work = $conversation->getWork();
        if ($work === null) {
            return $title;
        }

        $recipient = ConversationHelper::getRecipient($conversation, $user);
        if ($recipient === null) {
            return $title;
        }

        $type = null;

        $author = $work->getAuthor();
        if ($author->getId() === $recipient->getId()) {
            $type = $this->translator->trans('app.form.label.author');
        }

        $opponent = $work->getOpponent();
        if ($opponent !== null && $opponent->getId() === $recipient->getId()) {
            $type = $this->translator->trans('app.form.label.opponent');
        }

        $consultant = $work->getConsultant();
        if ($consultant !== null && $consultant->getId() === $recipient->getId()) {
            $type = $this->translator->trans('app.form.label.consultant');
        }

        $supervisor = $work->getSupervisor();
        if ($supervisor->getId() === $recipient->getId()) {
            $type = $this->translator->trans('app.form.label.supervisor');
        }

        if ($type !== null) {
            $title = sprintf('%s(%s) | %s | %s',
                $recipient->getFullNameDegree(),
                mb_strtolower($type),
                $work->getTitle(),
                $work->getDeadline()->format(DateFormatConstant::DATE->value)
            );
        }

        return $title;
    }
}
