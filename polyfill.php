<?php

namespace pmmp\encoding;

use pocketmine\utils\BinaryDataException;
use function class_alias;
use function gettype;
use function is_int;
use function strlen;
use function substr;

class_alias(BinaryDataException::class, DataDecodeException::class);

final class ByteBufferReader{

	private string $buffer;
	private int $offset = 0;

	/**
	 * Constructs a new ByteBufferReader.
	 * Offset will be initialized to 0.
	 */
	public function __construct(string $data){
		$this->buffer = $data;
	}

	/**
	 * Returns the string (byte array) that the reader is reading.
	 */
	public function getData() : string{
		return $this->buffer;
	}

	/**
	 * Reads $length raw bytes from the buffer at the current offset.
	 * The internal offset will be updated by this operation.
	 *
	 * @throws DataDecodeException if there are not enough bytes available
	 */
	public function readByteArray(int $length) : string{
		if($length === 0){
			return "";
		}
		if($length < 0){
			throw new \ValueError("Length cannot be negative");
		}

		$remaining = strlen($this->buffer) - $this->offset;
		if($remaining < $length){
			throw new DataDecodeException("Need at least $length bytes, but only have $remaining bytes");
		}

		return $length === 1 ? $this->buffer[$this->offset++] : substr($this->buffer, ($this->offset += $length) - $length, $length);
	}

	/**
	 * Returns the current internal read offset (the position
	 * from which the next read operation will start).
	 */
	public function getOffset() : int{
		return $this->offset;
	}

	/**
	 * Sets the internal read offset to the given value.
	 * The offset must be within the bounds of the buffer
	 * (0 <= offset <= used length).
	 *
	 * @throws \ValueError if the offset is out of bounds
	 */
	public function setOffset(int $offset) : void{
		if($offset < 0 || $offset > strlen($this->buffer)){
			throw new \ValueError("Offset must not be less than zero or greater than the available data size");
		}

		$this->offset = $offset;
	}

	/**
	 * Returns the number of bytes available to read after the
	 * current offset.
	 */
	public function getUnreadLength() : int{
		return strlen($this->buffer) - $this->offset;
	}

	/** @return mixed[] */
	public function __serialize() : array{
		//these are exposed as fake public properties in ext-encoding, so we need to mirror that here
		return ['buffer' => $this->buffer, 'offset' => $this->offset];
	}

	/** @param mixed[] $data */
	public function __unserialize(array $data) : void{
		//these are exposed as fake public properties in ext-encoding, so we need to mirror that here
		$this->buffer = $data['buffer'];
		$this->offset = $data['offset'];
	}

	/** @return mixed[] */
	public function __debugInfo() : array{
		//these are exposed as fake public properties in ext-encoding, so we need to mirror that here
		return ['buffer' => $this->buffer, 'offset' => $this->offset];
	}
}

final class ByteBufferWriter{

	private string $buffer;
	private int $offset;

	/**
	 * Constructs a new ByteBufferWriter.
     * The provided string will be written at the start of the buffer as if readByteArray() was called.
	 */
	public function __construct(string $prefix = ''){
		$this->buffer = $prefix;
		$this->offset = strlen($prefix);
	}

	/**
	 * Returns a string containing the written bytes.
	 * Reserved memory is not included.
	 */
	public function getData() : string{
		return $this->buffer;
	}

	/**
	 * Writes the given bytes to the buffer at the current offset.
	 * The internal offset will be updated by this operation.
	 *
	 * If the current buffer size is not big enough to add the given
	 * bytes, the buffer will be resized to either 2x its current size,
	 * or the actual size of the result, whichever is larger. This
	 * ensures the lowest number of reallocations.
	 */
	public function writeByteArray(string $value) : void{
		if($value === ""){
			return;
		}
		if($this->offset === strlen($this->buffer)){
			//normal append
			$this->buffer .= $value;
		}else{
			//splice in the middle - there's no fast way to do this in PHP, so L performance
			$prefix = substr($this->buffer, 0, $this->offset);
			//this will return an empty string if the new buffer is larger than the old one
			$suffix = substr($this->buffer, $this->offset + strlen($value));

			$this->buffer = $prefix . $value . $suffix;
		}
		$this->offset += strlen($value);
	}

	/**
	 * Returns the current internal write offset (the position
	 * from which the next write operation will start).
	 */
	public function getOffset() : int{
		return $this->offset;
	}

	/**
	 * Sets the internal write offset to the given value.
	 * The offset must be within the bounds of the buffer
	 * (0 <= offset <= reserved length).
	 *
	 * @throws \ValueError if the offset is out of bounds
	 */
	public function setOffset(int $offset) : void{
		if($offset < 0 || $offset > strlen($this->buffer)){
			throw new \ValueError("Offset must not be less than zero or greater than the buffer size");
		}

		$this->offset = $offset;
	}

	/**
	 * Returns the total number of bytes written.
	 * This will always be less than or equal to the reserved length.
	 */
	public function getUsedLength() : int{
		return strlen($this->buffer);
	}

	/**
	 * Returns the number of bytes reserved by the ByteBuffer.
	 * This value may be larger than the number of written bytes, as
	 * some memory may be preallocated to avoid reallocations.
	 */
	public function getReservedLength() : int{
		//reserving memory doesn't make sense in pure PHP since we can't splice strings
		return strlen($this->buffer);
	}

	/**
	 * Increases buffer capacity to the given value, if the capacity
	 * is less than this amount. Useful to avoid extra reallocations
	 * during large write operations when the needed capacity of the
	 * buffer is known in advance.
	 */
	public function reserve(int $length) : void{
		if($length <= 0){
			throw new \ValueError("Length must be greater than zero");
		}
		//NOOP - reserving memory doesn't make sense in pure PHP since we can't splice strings
	}

	/**
	 * Truncates the internal buffer to only the written part,
	 * discarding any unused reserved memory.
	 */
	public function trim() : void{
		//NOOP - reserving memory doesn't make sense in pure PHP since we can't splice strings
	}

	/**
	 * Clears all data from the buffer. The memory used is retained
	 * as reserved memory.
	 */
	public function clear() : void{
		$this->buffer = "";
		$this->offset = 0;
	}

	/** @return mixed[] */
	public function __serialize() : array{
		//these are exposed as fake public properties in ext-encoding, so we need to mirror that here
		return ['buffer' => $this->buffer, 'offset' => $this->offset];
	}

	/** @param mixed[] $data */
	public function __unserialize(array $data) : void{
		//these are exposed as fake public properties in ext-encoding, so we need to mirror that here
		$this->buffer = $data['buffer'];
		$this->offset = $data['offset'];
	}

	/** @return mixed[] */
	public function __debugInfo() : array{
		//these are exposed as fake public properties in ext-encoding, so we need to mirror that here
		return ['buffer' => $this->buffer, 'offset' => $this->offset];
	}
}

	use pocketmine\utils\Binary;use function var_dump;

	final class Byte{

	private function __construct(){}

	/** @throws DataDecodeException */
	public static function readUnsigned(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return ord($buffer->readByteArray(1));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsigned(string $bytes) : int{
		return self::readUnsigned(new ByteBufferReader($bytes));
	}

	public static function writeUnsigned(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(chr($value));
	}

	public static function packUnsigned(int $value) : string{
		return chr($value);
	}

	/** @throws DataDecodeException */
	public static function readSigned(\pmmp\encoding\ByteBufferReader $buffer) : int{
		$byte = ord($buffer->readByteArray(1));
		return Binary::signByte($byte);
	}

	/** @throws DataDecodeException */
	public static function unpackSigned(string $bytes) : int{
		return self::readSigned(new ByteBufferReader($bytes));
	}

	public static function writeSigned(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(chr($value));
	}

	public static function packSigned(int $value) : string{
		return chr($value);
	}
}


final class BE{

	private function __construct(){}

	/** @throws DataDecodeException */
	public static function readUnsignedShort(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readShort($buffer->readByteArray(2));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedShort(string $bytes) : int{
		return Binary::readShort($bytes);
	}

	public static function writeUnsignedShort(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeShort($value));
	}

	public static function packUnsignedShort(int $value) : string{
		return Binary::writeShort($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedShortArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readShort($buffer->readByteArray(2));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedShortArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			if(!is_int($value)){
				throw new \TypeError("Array must contain only int, " . gettype($value) . " given at position $offset");
			}
			$buffer->writeByteArray(Binary::writeShort($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedShort(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readSignedShort($buffer->readByteArray(2));
	}

	/** @throws DataDecodeException */
	public static function unpackSignedShort(string $bytes) : int{
		return Binary::readSignedShort($bytes);
	}

	public static function writeSignedShort(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		//Binary:: doesn't have different signed vs unsigned write methods
		$buffer->writeByteArray(Binary::writeShort($value));
	}

	public static function packSignedShort(int $value) : string{
		//Binary:: doesn't have different signed vs unsigned write methods
		return Binary::writeShort($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedShortArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readSignedShort($buffer->readByteArray(2));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedShortArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			if(!is_int($value)){
				throw new \TypeError("Array must contain only int, " . gettype($value) . " given at position $offset");
			}
			//Binary:: doesn't have different signed vs unsigned write methods
			$buffer->writeByteArray(Binary::writeShort($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readUnsignedInt(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//lovely inconsistency here!
		return Binary::unsignInt(Binary::readInt($buffer->readByteArray(4)));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedInt(string $bytes) : int{
		//lovely inconsistency here!
		return Binary::unsignInt(Binary::readInt($bytes));
	}

	public static function writeUnsignedInt(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeInt($value));
	}

	public static function packUnsignedInt(int $value) : string{
		return Binary::writeInt($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedIntArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::unsignInt(Binary::readInt($buffer->readByteArray(4)));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedIntArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			if(!is_int($value)){
				throw new \TypeError("Array must contain only int, " . gettype($value) . " given at position $offset");
			}
			$buffer->writeByteArray(Binary::writeInt($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedInt(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readInt($buffer->readByteArray(4));
	}

	/** @throws DataDecodeException */
	public static function unpackSignedInt(string $bytes) : int{
		return Binary::readInt($bytes);
	}

	public static function writeSignedInt(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeInt($value));
	}

	public static function packSignedInt(int $value) : string{
		return Binary::writeInt($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedIntArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readInt($buffer->readByteArray(4));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedIntArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			if(!is_int($value)){
				throw new \TypeError("Array must contain only int, " . gettype($value) . " given at position $offset");
			}
			$buffer->writeByteArray(Binary::writeInt($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readUnsignedLong(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//this is still signed, but exists for the purpose of code being self-documenting
		return Binary::readLong($buffer->readByteArray(8));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedLong(string $bytes) : int{
		return Binary::readLong($bytes);
	}

	public static function writeUnsignedLong(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeLong($value));
	}

	public static function packUnsignedLong(int $value) : string{
		return Binary::writeLong($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedLongArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			//this is still signed, but exists for the purpose of code being self-documenting
			$result[] = Binary::readLong($buffer->readByteArray(8));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedLongArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			if(!is_int($value)){
				throw new \TypeError("Array must contain only int, " . gettype($value) . " given at position $offset");
			}
			$buffer->writeByteArray(Binary::writeLong($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedLong(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//same as unsigned
		return Binary::readLong($buffer->readByteArray(8));
	}

	/** @throws DataDecodeException */
	public static function unpackSignedLong(string $bytes) : int{
		return Binary::readLong($bytes);
	}

	public static function writeSignedLong(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		//same as unsigned
		$buffer->writeByteArray(Binary::writeLong($value));
	}

	public static function packSignedLong(int $value) : string{
		//same as unsigned
		return Binary::writeLong($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedLongArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			//same as unsigned
			$result[] = Binary::readLong($buffer->readByteArray(8));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedLongArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			//same as unsigned
			if(!is_int($value)){
				throw new \TypeError("Array must contain only int, " . gettype($value) . " given at position $offset");
			}
			$buffer->writeByteArray(Binary::writeLong($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readFloat(\pmmp\encoding\ByteBufferReader $buffer) : float{
		return Binary::readFloat($buffer->readByteArray(4));
	}

	/** @throws DataDecodeException */
	public static function unpackFloat(string $bytes) : float{
		return Binary::readFloat($bytes);
	}

	public static function writeFloat(\pmmp\encoding\ByteBufferWriter $buffer, float $value) : void{
		$buffer->writeByteArray(Binary::writeFloat($value));
	}

	public static function packFloat(float $value) : string{
		return Binary::writeFloat($value);
	}

	/**
	 * @return float[]
	 * @phpstan-return list<float>
	 * @throws DataDecodeException
	 */
	public static function readFloatArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readFloat($buffer->readByteArray(4));
		}
		return $result;
	}

	/**
	 * @param float[] $values
	 * @phpstan-param list<float> $values
	 */
	public static function writeFloatArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			if(!is_float($value) && !is_int($value)){
				throw new \TypeError("Array must contain only float, " . gettype($value) . " given at position $offset");
			}
			$buffer->writeByteArray(Binary::writeFloat($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readDouble(\pmmp\encoding\ByteBufferReader $buffer) : float{
		return Binary::readDouble($buffer->readByteArray(8));
	}

	/** @throws DataDecodeException */
	public static function unpackDouble(string $bytes) : float{
		return Binary::readDouble($bytes);
	}

	public static function writeDouble(\pmmp\encoding\ByteBufferWriter $buffer, float $value) : void{
		$buffer->writeByteArray(Binary::writeDouble($value));
	}

	public static function packDouble(float $value) : string{
		return Binary::writeDouble($value);
	}

	/**
	 * @return float[]
	 * @phpstan-return list<float>
	 * @throws DataDecodeException
	 */
	public static function readDoubleArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readDouble($buffer->readByteArray(8));
		}
		return $result;
	}

	/**
	 * @param float[] $values
	 * @phpstan-param list<float> $values
	 */
	public static function writeDoubleArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		$offset = 0;
		foreach($values as $value){
			if(!is_float($value) && !is_int($value)){
				throw new \TypeError("Array must contain only float, " . gettype($value) . " given at position $offset");
			}
			$buffer->writeByteArray(Binary::writeDouble($value));
			++$offset;
		}
	}

	/** @throws DataDecodeException */
	public static function readUnsignedTriad(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readTriad($buffer->readByteArray(3));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedTriad(string $bytes) : int{
		return Binary::readTriad($bytes);
	}

	public static function writeUnsignedTriad(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeTriad($value));
	}

	public static function packUnsignedTriad(int $value) : string{
		return Binary::writeTriad($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedTriadArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readTriad($buffer->readByteArray(3));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedTriadArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeTriad($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedTriad(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//no Binary:: version of this
		return Binary::readTriad($buffer->readByteArray(3)) << 40 >> 40;
	}

	/** @throws DataDecodeException */
	public static function unpackSignedTriad(string $bytes) : int{
		return Binary::readTriad($bytes) << 40 >> 40;
	}

	public static function writeSignedTriad(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		//no Binary:: version of this
		$buffer->writeByteArray(Binary::writeTriad($value));
	}

	public static function packSignedTriad(int $value) : string{
		//no Binary:: version of this
		return Binary::writeTriad($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedTriadArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			//no Binary:: version of this
			$result[] = Binary::readTriad($buffer->readByteArray(3)) << 40 >> 40;
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedTriadArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			//no Binary:: version of this
			$buffer->writeByteArray(Binary::writeTriad($value));
		}
	}
}

final class LE{

	private function __construct(){}

	/** @throws DataDecodeException */
	public static function readUnsignedShort(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readLShort($buffer->readByteArray(2));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedShort(string $bytes) : int{
		return Binary::readLShort($bytes);
	}

	public static function writeUnsignedShort(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeLShort($value));
	}

	public static function packUnsignedShort(int $value) : string{
		return Binary::writeLShort($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedShortArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readLShort($buffer->readByteArray(2));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedShortArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeLShort($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedShort(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readSignedLShort($buffer->readByteArray(2));
	}

	/** @throws DataDecodeException */
	public static function unpackSignedShort(string $bytes) : int{
		return Binary::readSignedLShort($bytes);
	}

	public static function writeSignedShort(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		//Binary:: doesn't have different signed vs unsigned write methods
		$buffer->writeByteArray(Binary::writeLShort($value));
	}

	public static function packSignedShort(int $value) : string{
		//Binary:: doesn't have different signed vs unsigned write methods
		return Binary::writeLShort($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedShortArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readSignedLShort($buffer->readByteArray(2));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedShortArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			//Binary:: doesn't have different signed vs unsigned write methods
			$buffer->writeByteArray(Binary::writeLShort($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readUnsignedInt(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//lovely inconsistency here!
		return Binary::unsignInt(Binary::readLInt($buffer->readByteArray(4)));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedInt(string $bytes) : int{
		//lovely inconsistency here!
		return Binary::unsignInt(Binary::readLInt($bytes));
	}

	public static function writeUnsignedInt(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeLInt($value));
	}

	public static function packUnsignedInt(int $value) : string{
		return Binary::writeLInt($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedIntArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::unsignInt(Binary::readLInt($buffer->readByteArray(4)));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedIntArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeLInt($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedInt(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readLInt($buffer->readByteArray(4));
	}

	/** @throws DataDecodeException */
	public static function unpackSignedInt(string $bytes) : int{
		return Binary::readLInt($bytes);
	}

	public static function writeSignedInt(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeLInt($value));
	}

	public static function packSignedInt(int $value) : string{
		return Binary::writeLInt($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedIntArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readLInt($buffer->readByteArray(4));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedIntArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeLInt($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readUnsignedLong(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//this is still signed, but exists for the purpose of code being self-documenting
		return Binary::readLLong($buffer->readByteArray(8));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedLong(string $bytes) : int{
		//this is still signed, but exists for the purpose of code being self-documenting
		return Binary::readLLong($bytes);
	}

	public static function writeUnsignedLong(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeLLong($value));
	}

	public static function packUnsignedLong(int $value) : string{
		return Binary::writeLLong($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedLongArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			//this is still signed, but exists for the purpose of code being self-documenting
			$result[] = Binary::readLLong($buffer->readByteArray(8));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedLongArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeLLong($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedLong(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//same as unsigned
		return Binary::readLLong($buffer->readByteArray(8));
	}

	/** @throws DataDecodeException */
	public static function unpackSignedLong(string $bytes) : int{
		//same as unsigned
		return Binary::readLLong($bytes);
	}

	public static function writeSignedLong(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		//same as unsigned
		$buffer->writeByteArray(Binary::writeLLong($value));
	}

	public static function packSignedLong(int $value) : string{
		//same as unsigned
		return Binary::writeLLong($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedLongArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			//same as unsigned
			$result[] = Binary::readLLong($buffer->readByteArray(8));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedLongArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			//same as unsigned
			$buffer->writeByteArray(Binary::writeLLong($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readFloat(\pmmp\encoding\ByteBufferReader $buffer) : float{
		return Binary::readLFloat($buffer->readByteArray(4));
	}

	/** @throws DataDecodeException */
	public static function unpackFloat(string $bytes) : float{
		return Binary::readLFloat($bytes);
	}

	public static function writeFloat(\pmmp\encoding\ByteBufferWriter $buffer, float $value) : void{
		$buffer->writeByteArray(Binary::writeLFloat($value));
	}

	public static function packFloat(float $value) : string{
		return Binary::writeLFloat($value);
	}

	/**
	 * @return float[]
	 * @phpstan-return list<float>
	 * @throws DataDecodeException
	 */
	public static function readFloatArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readLFloat($buffer->readByteArray(4));
		}
		return $result;
	}

	/**
	 * @param float[] $values
	 * @phpstan-param list<float> $values
	 */
	public static function writeFloatArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeLFloat($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readDouble(\pmmp\encoding\ByteBufferReader $buffer) : float{
		return Binary::readLDouble($buffer->readByteArray(8));
	}

	/** @throws DataDecodeException */
	public static function unpackDouble(string $bytes) : float{
		return Binary::readLDouble($bytes);
	}

	public static function writeDouble(\pmmp\encoding\ByteBufferWriter $buffer, float $value) : void{
		$buffer->writeByteArray(Binary::writeLDouble($value));
	}

	public static function packDouble(float $value) : string{
		return Binary::writeLDouble($value);
	}

	/**
	 * @return float[]
	 * @phpstan-return list<float>
	 * @throws DataDecodeException
	 */
	public static function readDoubleArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readLDouble($buffer->readByteArray(8));
		}
		return $result;
	}

	/**
	 * @param float[] $values
	 * @phpstan-param list<float> $values
	 */
	public static function writeDoubleArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeLDouble($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readUnsignedTriad(\pmmp\encoding\ByteBufferReader $buffer) : int{
		return Binary::readLTriad($buffer->readByteArray(3));
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedTriad(string $bytes) : int{
		return Binary::readLTriad($bytes);
	}

	public static function writeUnsignedTriad(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeLTriad($value));
	}

	public static function packUnsignedTriad(int $value) : string{
		return Binary::writeLTriad($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedTriadArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readLTriad($buffer->readByteArray(3));
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedTriadArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			$buffer->writeByteArray(Binary::writeLTriad($value));
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedTriad(\pmmp\encoding\ByteBufferReader $buffer) : int{
		//no Binary:: version of this
		return Binary::readLTriad($buffer->readByteArray(3)) << 40 >> 40;
	}

	/** @throws DataDecodeException */
	public static function unpackSignedTriad(string $bytes) : int{
		return Binary::readLTriad($bytes) << 40 >> 40;
	}

	public static function writeSignedTriad(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		$buffer->writeByteArray(Binary::writeLTriad($value));
	}

	public static function packSignedTriad(int $value) : string{
		return Binary::writeLTriad($value);
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedTriadArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		for($i = 0; $i < $count; ++$i){
			//no Binary:: version of this
			$result[] = Binary::readLTriad($buffer->readByteArray(3)) << 40 >> 40;
		}
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedTriadArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			//no Binary:: version of this
			$buffer->writeByteArray(Binary::writeLTriad($value));
		}
	}
}

final class VarInt{

	private function __construct(){}

	/** @throws DataDecodeException */
	public static function readUnsignedInt(\pmmp\encoding\ByteBufferReader $buffer) : int{
		$offset = $buffer->getOffset();
		$result = Binary::readUnsignedVarInt($buffer->getData(), $offset);
		$buffer->setOffset($offset);
		return $result;
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedInt(string $bytes) : int{
		$offset = 0;
		return Binary::readUnsignedVarInt($bytes, $offset);
	}

	public static function writeUnsignedInt(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		try{
			$raw = Binary::writeUnsignedVarInt($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
		$buffer->writeByteArray($raw);
	}

	public static function packUnsignedInt(int $value) : string{
		try{
			return Binary::writeUnsignedVarInt($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedIntArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		$data = $buffer->getData();
		$offset = $buffer->getOffset();
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readUnsignedVarInt($data, $offset);
		}
		$buffer->setOffset($offset);
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedIntArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			try{
				$raw = Binary::writeUnsignedVarInt($value);
			}catch(\InvalidArgumentException $e){
				throw new \ValueError($e->getMessage(), 0, $e);
			}
			$buffer->writeByteArray($raw);
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedInt(\pmmp\encoding\ByteBufferReader $buffer) : int{
		$offset = $buffer->getOffset();
		$result = Binary::readVarInt($buffer->getData(), $offset);
		$buffer->setOffset($offset);
		return $result;
	}

	/** @throws DataDecodeException */
	public static function unpackSignedInt(string $bytes) : int{
		$offset = 0;
		return Binary::readVarInt($bytes, $offset);
	}

	public static function writeSignedInt(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		try{
			$raw = Binary::writeVarInt($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
		$buffer->writeByteArray($raw);
	}

	public static function packSignedInt(int $value) : string{
		try{
			return Binary::writeVarInt($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedIntArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		$data = $buffer->getData();
		$offset = $buffer->getOffset();
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readVarInt($data, $offset);
		}
		$buffer->setOffset($offset);
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedIntArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			try{
				$raw = Binary::writeVarInt($value);
			}catch(\InvalidArgumentException $e){
				throw new \ValueError($e->getMessage(), 0, $e);
			}
			$buffer->writeByteArray($raw);
		}
	}

	/** @throws DataDecodeException */
	public static function readUnsignedLong(\pmmp\encoding\ByteBufferReader $buffer) : int{
		$offset = $buffer->getOffset();
		$result = Binary::readUnsignedVarLong($buffer->getData(), $offset);
		$buffer->setOffset($offset);
		return $result;
	}

	/** @throws DataDecodeException */
	public static function unpackUnsignedLong(string $bytes) : int{
		$offset = 0;
		return Binary::readUnsignedVarLong($bytes, $offset);
	}

	public static function writeUnsignedLong(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		try{
			$raw = Binary::writeUnsignedVarLong($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
		$buffer->writeByteArray($raw);
	}

	public static function packUnsignedLong(int $value) : string{
		try{
			return Binary::writeUnsignedVarLong($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readUnsignedLongArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		$data = $buffer->getData();
		$offset = $buffer->getOffset();
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readUnsignedVarLong($data, $offset);
		}
		$buffer->setOffset($offset);
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeUnsignedLongArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			try{
				$raw = Binary::writeUnsignedVarLong($value);
			}catch(\InvalidArgumentException $e){
				throw new \ValueError($e->getMessage(), 0, $e);
			}
			$buffer->writeByteArray($raw);
		}
	}

	/** @throws DataDecodeException */
	public static function readSignedLong(\pmmp\encoding\ByteBufferReader $buffer) : int{
		$offset = $buffer->getOffset();
		$result = Binary::readVarLong($buffer->getData(), $offset);
		$buffer->setOffset($offset);
		return $result;
	}

	/** @throws DataDecodeException */
	public static function unpackSignedLong(string $bytes) : int{
		$offset = 0;
		return Binary::readVarLong($bytes, $offset);
	}

	public static function writeSignedLong(\pmmp\encoding\ByteBufferWriter $buffer, int $value) : void{
		try{
			$raw = Binary::writeVarLong($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
		$buffer->writeByteArray($raw);
	}

	public static function packSignedLong(int $value) : string{
		try{
			return Binary::writeVarLong($value);
		}catch(\InvalidArgumentException $e){
			throw new \ValueError($e->getMessage(), 0, $e);
		}
	}

	/**
	 * @return int[]
	 * @phpstan-return list<int>
	 * @throws DataDecodeException
	 */
	public static function readSignedLongArray(\pmmp\encoding\ByteBufferReader $buffer, int $count) : array{
		$result = [];
		$data = $buffer->getData();
		$offset = $buffer->getOffset();
		for($i = 0; $i < $count; ++$i){
			$result[] = Binary::readVarLong($data, $offset);
		}
		$buffer->setOffset($offset);
		return $result;
	}

	/**
	 * @param int[] $values
	 * @phpstan-param list<int> $values
	 */
	public static function writeSignedLongArray(\pmmp\encoding\ByteBufferWriter $buffer, array $values) : void{
		foreach($values as $value){
			try{
				$raw = Binary::writeVarLong($value);
			}catch(\InvalidArgumentException $e){
				throw new \ValueError($e->getMessage(), 0, $e);
			}
			$buffer->writeByteArray($raw);
		}
	}
}

