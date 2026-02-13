<?php

class ConstantStringValue
{
    public function __construct($constantName)
    {
        $this->constantName = $constantName;
    }

    public function __toString()
    {
        if (defined($this->constantName)) {
            return constant($this->constantName);
        }

        return $this->constantName;
    }
}

function displayConstant($name)
{
    return new ConstantStringValue($name);
}

function asset($path) {
    return getBaseUrl() . 'assets/' . ltrim($path, '/');
}
