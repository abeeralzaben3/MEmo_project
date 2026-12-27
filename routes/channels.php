<?php

use App\Support\ConversationAccess;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('memo.chat.{child}.{parent}.{specialist}', ConversationAccess::channel(...));
