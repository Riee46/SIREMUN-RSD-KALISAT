import React from 'react'
import { NavLink } from 'react-router-dom'

interface tautanProps {
  namaTautan?: string;
  linkTautan?: string;
  weightFont?: string;
  textSize?: string;
  classname?: string;
  onClick?: () => void;
}

const isExternalLink = (url?: string) => {
  if (!url) return false
  return /^(https?:\/\/|mailto:|tel:)/i.test(url.trim())
}

const Tautan = ({
  namaTautan,
  linkTautan,
  weightFont,
  textSize,
  classname,
  onClick,
}: tautanProps) => {
  const targetUrl = linkTautan || ''
  const combinedClass = `text-[#17633E] ${weightFont ? `font-${weightFont}` : ''} ${textSize || ''} cursor-pointer ${classname || ''}`.trim()

  if (isExternalLink(targetUrl)) {
    return (
      <a
        href={targetUrl}
        target='_blank'
        rel='noopener noreferrer'
        className={combinedClass}
        onClick={onClick}
      >
        {namaTautan}
      </a>
    )
  }

  return (
    <NavLink
      to={targetUrl}
      className={combinedClass}
      onClick={onClick}
    >
      {namaTautan}
    </NavLink>
  )
}

export default Tautan