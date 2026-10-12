import React from 'react'
import { NavLink } from 'react-router-dom';

interface tautanProps {
    namaTautan?: string;
    linkTautan?: string;
    weightFont?: string;
    textSize?: string;
    classname?: string;
}

const Tautan = ({namaTautan, linkTautan, weightFont, textSize, classname}: tautanProps) => {
  return (
    <NavLink to={linkTautan || ""} className={`text-[#17633E] font-${weightFont} ${textSize} cursor-pointer ${classname}`}>{namaTautan}</NavLink>
  )
}

export default Tautan