<?php

class Solution
{

    /**
     * @param Integer[] $nums
     * @return Integer[]
     */
    function smallerNumbersThanCurrent($nums)
    {
        $count = array_fill(0, 101, 0);

        foreach ($nums as $num) {
            $count[$num]++;
        }

        $smaller = [];
        $sum = 0;

        for ($value = 0; $value <= 100; $value++) {
            $smaller[$value] = $sum;
            $sum += $count[$value];
        }

        $result = [];

        foreach ($nums as $num) {
            $result[] = $smaller[$num];
        }

        return $result;
    }
}