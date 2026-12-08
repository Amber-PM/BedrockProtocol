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

namespace pocketmine\network\mcpe\protocol\types;

use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\protocol\PacketDecodeException;
use pocketmine\network\mcpe\protocol\serializer\CommonTypes;
use function strlen;

final class MusicPlaybackFailureEntry{
	private const MAX_DESCRIPTION_BYTES = 65536;

	public function __construct(
		private readonly MusicPlaybackState $state,
		private readonly string $description
	){
		if(strlen($this->description) > self::MAX_DESCRIPTION_BYTES){
			throw new \InvalidArgumentException("Music playback failure description exceeds " . self::MAX_DESCRIPTION_BYTES . " bytes");
		}
	}

	public function getState() : MusicPlaybackState{
		return $this->state;
	}

	public function getDescription() : string{
		return $this->description;
	}

	public static function read(ByteBufferReader $in) : self{
		$state = MusicPlaybackState::fromPacket(CommonTypes::getString($in));
		$descriptionLength = VarInt::readUnsignedInt($in);
		if($descriptionLength > self::MAX_DESCRIPTION_BYTES){
			throw new PacketDecodeException("Music playback failure description exceeds " . self::MAX_DESCRIPTION_BYTES . " bytes");
		}
		return new self($state, $in->readByteArray($descriptionLength));
	}

	public function write(ByteBufferWriter $out) : void{
		CommonTypes::putString($out, $this->state->value);
		CommonTypes::putString($out, $this->description);
	}
}
