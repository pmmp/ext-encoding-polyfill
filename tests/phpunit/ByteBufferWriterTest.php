<?php

namespace pmmp\encoding;

use PHPUnit\Framework\TestCase;

class ByteBufferWriterTest extends TestCase{

	public function testWriteMidBuffer() : void{
		$writer = new ByteBufferWriter();
		$writer->writeByteArray("hello world");
		$writer->setOffset(6);

		$writer->writeByteArray("banana");
		//new buffer longer than old buffer, should expand
		$this->assertSame("hello banana", $writer->getData());

		$this->assertSame(12, $writer->getOffset());

		$writer->setOffset(6);
		$writer->writeByteArray("kiwi");
		//new buffer shorter than old buffer
		$this->assertSame("hello kiwina", $writer->getData());
		$this->assertSame(10, $writer->getOffset());
	}
}
