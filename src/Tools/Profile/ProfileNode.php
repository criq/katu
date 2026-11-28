<?php

namespace Katu\Tools\Profile;

use Twig\Attribute\YieldReady;
use Twig\Compiler;
use Twig\Node\Node;

/**
 * @internal
 */
#[YieldReady]
final class ProfileNode extends Node
{
	public function __construct(Node $name, Node $body, int $lineno)
	{
		parent::__construct([
			"name" => $name,
			"body" => $body,
		], [], $lineno);
	}

	public function compile(Compiler $compiler)
	{
		$var = $compiler->getVarName();
		$compiler
			->addDebugInfo($this)
			->write(sprintf("\$%s = microtime(true);\n", $var))
			->write("try {\n")
			->indent()
			->subcompile($this->getNode("body"))
			->outdent()
			->write("} finally {\n")
			->indent()
			->write("\\Katu\\Tools\\Profile\\ProfilerContext::addMeasuredSegment(")
			->subcompile($this->getNode("name"))
			->raw(sprintf(", microtime(true) - \$%s);\n", $var))
			->outdent()
			->write("}\n");
	}
}
