<?php
declare(strict_types=1);

namespace App\Controllers\Api;

use App\Core\ApiResult;
use App\Core\HttpException;
use App\Models\MemberNotification;
use App\Models\User;

final class MemberNotificationApiController extends BaseApiController
{
    public function index(): ApiResult
    {
        try {
            $notifications = [];
            foreach (MemberNotification::membersForUser($this->user) as $memberId) {
                $notifications = array_merge($notifications, MemberNotification::listForMember($memberId, $this->user['role'] !== User::ROLE_JUNIOR));
            }
            usort($notifications, static fn(array $a, array $b): int => (int) $b['id'] <=> (int) $a['id']);
            return ApiResult::ok(array_slice($notifications, 0, 100));
        } catch (\Throwable $e) {
            // Notifications pas encore migrees sur le schema board_* : liste vide plutot qu'une erreur.
            \App\Core\ErrorHandler::log($e);
            return ApiResult::ok([]);
        }
    }

    public function unreadCount(): ApiResult
    {
        try {
            $count = 0;
            $includeComments = $this->user['role'] !== User::ROLE_JUNIOR;
            foreach (MemberNotification::membersForUser($this->user) as $memberId) {
                $count += MemberNotification::unreadCountForMember($memberId, $includeComments);
            }
            return ApiResult::ok($count);
        } catch (\Throwable $e) {
            return ApiResult::ok(0);
        }
    }

    public function markRead(string $id): ApiResult
    {
        $notificationId = $this->id($id, 'Notification');
        foreach (MemberNotification::membersForUser($this->user) as $memberId) {
            foreach (MemberNotification::listForMember($memberId, $this->user['role'] !== User::ROLE_JUNIOR) as $notification) {
                if ((int) $notification['id'] === $notificationId) {
                    MemberNotification::markRead($memberId, $notificationId, $this->user['role'] !== User::ROLE_JUNIOR);
                    return ApiResult::noContent();
                }
            }
        }
        throw HttpException::notFound('Notification introuvable.');
    }
}
