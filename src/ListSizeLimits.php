<?php

/*
 * This file is part of BedrockProtocol.
 * Copyright (C) 2014-2022 PocketMine Team <https://github.com/pmmp/BedrockProtocol>
 *
 * BedrockProtocol is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Lesser General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 */


declare(strict_types=1);

namespace pocketmine\network\mcpe\protocol;

final class ListSizeLimits{

	private function __construct(){
		//NOOP
	}

	public const INVENTORY_TRANSACTION_ACTIONS = 100;
	public const INVENTORY_TRANSACTION_CHANGED_SLOTS = 100;
	public const ITEM_STACK_REQUEST_ACTIONS = 100;
	public const ITEM_STACK_REQUEST_PACKET_REQUESTS = 100;
	public const PLAYER_AUTH_INPUT_BLOCK_ACTIONS = 100;
	public const RESOURCE_PACK_CLIENT_RESPONSE_PACK_IDS = 1024;
}