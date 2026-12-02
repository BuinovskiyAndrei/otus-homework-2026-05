<?php

class Solution
{

    /**
     * @param Integer[] $nums
     * @param Integer $target
     * @return Integer[]
     */
    function twoSum($nums, $target)
    {
        $seen = [];

        foreach ($nums as $i => $num) {

            $need = $target - $num;

            if (array_key_exists($need, $seen)) {
                return [$seen[$need], $i];
            }

            $seen[$num] = $i;
        }
    }
}