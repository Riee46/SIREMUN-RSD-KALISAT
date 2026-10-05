import React from 'react'
import { NavLink } from 'react-router-dom';

interface tautanProps {
    namaTautan?: string;
    linkTautan?: string;
    weightFont?: string;
    textSize?: string;
}

const Tautan = ({namaTautan, linkTautan, weightFont, textSize}: tautanProps) => {
  return (
    // <a href={linkTautan} onClick={onClick} className={`text-[#17633E] font-${weightFont} ${textSize} cursor-pointer`}>{namaTautan}</a>
    <NavLink to={linkTautan || ""} className={`text-[#17633E] font-${weightFont} ${textSize} cursor-pointer`}>{namaTautan}</NavLink>
  )
}

export default Tautan