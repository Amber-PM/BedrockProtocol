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

use pmmp\encoding\Byte;
use pmmp\encoding\ByteBufferReader;
use pmmp\encoding\ByteBufferWriter;
use pmmp\encoding\VarInt;
use pocketmine\network\mcpe\protocol\serializer\CommonTypes;
use pocketmine\network\mcpe\protocol\types\inventory\ItemStackWrapper;
use function count;
use function strlen;

final class VirtualContainerOpenPacket extends DataPacket implements ClientboundPacket{
	public const NETWORK_ID = ProtocolInfo::VIRTUAL_CONTAINER_OPEN_PACKET;

	private const MAX_TITLE_BYTES = 256;
	private const MAX_SLOTS = 54;

	private int $containerId;

	private int $sessionId;

	private string $title;

	/** @phpstan-var list<ItemStackWrapper> */
	private array $slots;

	/**
	 * @phpstan-param list<ItemStackWrapper> $slots
	 */
	public static function create(int $containerId, int $sessionId, string $title, array $slots) : self{
		if($containerId < 0 || $containerId > 255){
			throw new \InvalidArgumentException("Container ID must fit in an unsigned byte");
		}
		$error = self::getValidationError($sessionId, $title, count($slots));
		if($error !== null){
			throw new \InvalidArgumentException($error);
		}
		$result = new self;
		$result->containerId = $containerId;
		$result->sessionId = $sessionId;
		$result->title = $title;
		$result->slots = $slots;
		return $result;
	}

	public function getContainerId() : int{
		return $this->containerId;
	}

	public function getSessionId() : int{
		return $this->sessionId;
	}

	public function getTitle() : string{
		return $this->title;
	}

	/**
	 * @return ItemStackWrapper[]
	 * @phpstan-return list<ItemStackWrapper>
	 */
	public function getSlots() : array{
		return $this->slots;
	}

	private static function getValidationError(int $sessionId, string $title, int $slotCount) : ?string{
		return match(true){
			$sessionId === 0 => "Virtual container session ID must be nonzero",
			strlen($title) > self::MAX_TITLE_BYTES => "Virtual container title exceeds " . self::MAX_TITLE_BYTES . " bytes",
			$slotCount < 1 || $slotCount > self::MAX_SLOTS => "Invalid virtual container slot count: $slotCount",
			default => null,
		};
	}

	protected function encodePayload(ByteBufferWriter $out, int $protocolId) : void{
		if($protocolId < ProtocolInfo::PROTOCOL_1_26_70){
			throw new \InvalidArgumentException(self::class . " requires Bedrock 26.70");
		}
		Byte::writeUnsigned($out, $this->containerId);
		VarInt::writeUnsignedLong($out, $this->sessionId);
		CommonTypes::putString($out, $this->title);
		VarInt::writeUnsignedInt($out, count($this->slots));
		foreach($this->slots as $item){
			CommonTypes::putItemStackWrapper($out, $protocolId, $item, true);
		}
	}

	protected function decodePayload(ByteBufferReader $in, int $protocolId) : void{
		if($protocolId < ProtocolInfo::PROTOCOL_1_26_70){
			throw new PacketDecodeException(self::class . " requires Bedrock 26.70");
		}
		$containerId = Byte::readUnsigned($in);
		$sessionId = VarInt::readUnsignedLong($in);
		$title = CommonTypes::getString($in);
		$count = VarInt::readUnsignedInt($in);
		$error = self::getValidationError($sessionId, $title, $count);
		if($error !== null){
			throw new PacketDecodeException($error);
		}
		$slots = [];
		for($i = 0; $i < $count; ++$i){
			$slots[] = CommonTypes::getItemStackWrapper($in, $protocolId, true);
		}
		$this->containerId = $containerId;
		$this->sessionId = $sessionId;
		$this->title = $title;
		$this->slots = $slots;
	}

	public function handle(PacketHandlerInterface $handler) : bool{
		return $handler->handleVirtualContainerOpen($this);
	}
}
