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

namespace App\Tests\Unit\Domain\ConversationMessage\Form;

use App\Domain\Conversation\Entity\Conversation;
use App\Domain\ConversationMessage\Form\ConversationMessageForm;
use App\Domain\ConversationMessage\Model\ConversationMessageModel;
use App\Domain\User\Entity\User;
use Generator;
use PHPUnit\Framework\Attributes\{
    DataProvider,
    AllowMockObjectsWithoutExpectations
};
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Form\Test\Traits\ValidatorExtensionTrait;
use Symfony\Component\Form\Test\TypeTestCase;

class ConversationMessageFormTest extends TypeTestCase
{
    use ValidatorExtensionTrait;

    #[AllowMockObjectsWithoutExpectations]
    #[DataProvider('provideSubmitValidDataCases')]
    public function testSubmitValidData(
        array $data,
        bool $isValid
    ): void {
        $conversationMessageModel = new ConversationMessageModel;
        $conversationMessageModel->conversation = $this->createStub(Conversation::class);
        $conversationMessageModel->owner = $this->createStub(User::class);

        $options = [
            'user' => $this->getUserMock()
        ];
        $form = $this->factory->create(ConversationMessageForm::class, $conversationMessageModel, $options);

        $form->submit($data);

        $this->assertTrue($form->isSynchronized());
        $this->assertEquals($isValid, $form->isValid());
    }

    public static function provideSubmitValidDataCases(): Generator
    {
        yield [['content' => 'text'], true];
        yield [['content' => null], true];
    }

    private function getUserMock(): MockObject
    {
        $user = $this->getMockBuilder(User::class)
            ->disableOriginalConstructor()
            ->getMock();

        $user->method('getMessageHeaderFooter')
            ->willReturn('');

        return $user;
    }
}
