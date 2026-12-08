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

namespace pocketmine\network\mcpe\protocol\types\sound;

use pocketmine\network\mcpe\protocol\PacketDecodeException;
use pocketmine\network\mcpe\protocol\types\PacketIntEnumTrait;

enum AudioContentPlaybackType : int{
	use PacketIntEnumTrait;

	case MUSIC = 0;
	case SOUND = 1;
	case CONCURRENT_MUSIC = 2;

	public function getNetworkName() : string{
		return match($this){
			self::MUSIC => "music",
			self::SOUND => "sound",
			self::CONCURRENT_MUSIC => "concurrentmusic",
		};
	}

	public static function fromNetworkName(string $name) : self{
		return match($name){
			"music" => self::MUSIC,
			"sound" => self::SOUND,
			"concurrentmusic" => self::CONCURRENT_MUSIC,
			default => throw new PacketDecodeException("Unknown audio content playback type $name"),
		};
	}
}
